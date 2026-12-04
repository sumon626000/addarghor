<?php

namespace App\Services;

use App\Enums\StaffRole;
use App\Models\AppSetting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoMembers
{
    public function available(): bool
    {
        return app()->environment('local', 'testing');
    }

    public function seed(): int
    {
        abort_unless($this->available(), 403);

        return DB::transaction(function (): int {
            AppSetting::query()->lockForUpdate()->findOrFail(1);
            $memberRole = Role::query()->where('name', StaffRole::Member->value)->firstOrFail();
            $created = 0;
            foreach (['মায়া · Maya', 'রাফি · Rafi', 'নীরা · Nira', 'সায়েম · Sayem', 'তুলি · Tuli'] as $index => $name) {
                $email = 'adda-demo-'.($index + 1).'@example.invalid';
                $user = User::query()->firstOrNew(['email' => $email]);
                if ($user->exists) {
                    continue;
                }

                $user->forceFill([
                    'name' => $name,
                    'role_id' => $memberRole->id,
                    'password' => Str::random(48),
                    'is_demo' => true,
                ])->save();
                $created++;
            }
            app(AuditLogger::class)->record('demo.seeded', after: ['created' => $created]);

            return $created;
        });
    }

    public function remove(): int
    {
        abort_unless($this->available(), 403);

        return DB::transaction(function (): int {
            AppSetting::query()->lockForUpdate()->findOrFail(1);
            $removed = User::query()->where('is_demo', true)
                ->whereHas('role', fn (Builder $query) => $query->where('name', StaffRole::Member->value))
                ->whereDoesntHave('auditLogs')
                ->delete();
            app(AuditLogger::class)->record('demo.removed', after: ['removed' => $removed]);

            return $removed;
        });
    }
}
