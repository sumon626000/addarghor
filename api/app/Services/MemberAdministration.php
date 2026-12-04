<?php

namespace App\Services;

use App\Enums\StaffRole;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberAdministration
{
    public static function members(): Builder
    {
        return User::query()->whereHas('role', fn (Builder $query) => $query->where('name', StaffRole::Member->value))
            ->when(app()->isProduction(), fn (Builder $query) => $query->where('is_demo', false));
    }

    public static function maskedPhone(?string $phone): ?string
    {
        return $phone === null ? null : '•••• '.substr($phone, -4);
    }

    public function add(User $actor, array $input): User
    {
        Gate::forUser($actor)->authorize('create', User::class);
        $data = Validator::make($input, [
            'phone' => ['required', 'string', 'max:16'],
            'name' => ['required', 'string', 'max:80'],
            'locale' => ['required', 'in:bn,en'],
        ])->validate();
        $phone = OtpCodes::normalizePhone($data['phone']);

        return DB::transaction(function () use ($actor, $data, $phone): User {
            $user = new User;
            $user->forceFill([
                'name' => trim($data['name']), 'phone' => $phone, 'language' => $data['locale'],
                'role_id' => Role::query()->where('name', StaffRole::Member->value)->firstOrFail()->id,
                'password' => Str::random(48),
            ])->save();

            app(AuditLogger::class)->record('member.created', $user, after: ['language' => $user->language], actor: $actor);

            return $user;
        });
    }

    public function changeStatus(User $actor, User $target, string $status, string $reason): void
    {
        $data = Validator::make(compact('status', 'reason'), [
            'status' => ['required', 'in:active,banned,suspended'],
            'reason' => ['required', 'string', 'max:300'],
        ])->validate();

        $this->change($actor, $target, 'member.status_changed', $data['reason'], function (User $member) use ($status, $reason): array {
            $before = ['status' => $member->account_status, 'reason' => $member->account_reason];
            $member->forceFill([
                'account_status' => $status,
                'account_reason' => $status === 'active' ? null : $reason,
            ])->save();

            return [$before, ['status' => $status]];
        });
    }

    public function adjustAccess(User $actor, User $target, int $days, string $direction, string $reason): void
    {
        $data = Validator::make(compact('days', 'direction', 'reason'), [
            'days' => ['required', 'integer', 'between:1,365'],
            'direction' => ['required', 'in:extend,shorten'],
            'reason' => ['required', 'string', 'max:300'],
        ])->validate();

        $this->change($actor, $target, 'member.access_changed', $data['reason'], function (User $member) use ($days, $direction): array {
            $existing = $member->member_access_until;
            abort_if($direction === 'shorten' && ($existing === null || $existing->isPast()), 409);
            $origin = $existing?->isFuture() ? $existing : Carbon::now();
            $expiry = $origin->copy()->addDays($direction === 'extend' ? $days : -$days);
            $member->forceFill(['member_access_until' => $expiry])->save();

            return [
                ['access_until' => $existing?->toISOString()],
                ['access_until' => $expiry->toISOString()],
            ];
        });
    }

    public function forceLogout(User $actor, User $target, string $reason): void
    {
        $data = Validator::make(compact('reason'), ['reason' => ['required', 'string', 'max:300']])->validate();
        $this->change($actor, $target, 'member.sessions_revoked', $data['reason'], function (User $member): array {
            $count = DB::table('member_sessions')->where('user_id', $member->id)->delete();

            return [[], ['revoked_sessions' => $count]];
        });
    }

    public function revealPhone(User $actor, User $target): ?string
    {
        Gate::forUser($actor)->authorize('viewFullPhone', $target);
        $member = self::members()->findOrFail($target->id);
        if ($member->phone !== null) {
            app(AuditLogger::class)->record('member.phone_viewed', $member, actor: $actor);
        }

        return $member->phone;
    }

    public function export(User $actor): StreamedResponse
    {
        Gate::forUser($actor)->authorize('exportMembers', User::class);
        app(AuditLogger::class)->record('member.csv_exported', actor: $actor);

        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['id', 'name', 'nickname', 'phone', 'status', 'manual_access_until'], escape: '');
            foreach (self::members()->lazyById(250) as $member) {
                $fields = [
                    $member->id, $member->name, $member->nickname, $member->phone,
                    $member->account_status, $member->member_access_until?->toISOString(),
                ];
                fputcsv($stream, array_map(self::csvCell(...), $fields), escape: '');
            }
            fclose($stream);
        }, 'members.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private static function csvCell(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/\A[\s\x{FEFF}]*[=+\-@]|\A[\t\r\n]/u', $text) ? "'".$text : $text;
    }

    private function change(User $actor, User $target, string $action, string $reason, Closure $change): void
    {
        DB::transaction(function () use ($actor, $target, $action, $reason, $change): void {
            $member = self::members()->lockForUpdate()->findOrFail($target->id);
            Gate::forUser($actor)->authorize('update', $member);
            [$before, $after] = $change($member);
            app(AuditLogger::class)->record($action, $member, $before, $after + ['reason' => $reason], $actor);
        });
    }
}
