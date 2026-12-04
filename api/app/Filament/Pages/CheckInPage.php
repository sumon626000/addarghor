<?php

namespace App\Filament\Pages;

use App\Enums\StaffPermission;
use App\Models\Adda;
use App\Services\AddaGate;
use App\Services\AddaMode;
use App\Services\AuditLogger;
use Filament\Pages\Page;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CheckInPage extends Page
{
    protected string $view = 'filament.pages.check-in';

    protected static ?string $slug = 'check-in';

    public ?int $event = null;

    public string $qr = '';

    public string $nickname = '';

    public string $message = '';

    public string $memberName = '';

    public static function getNavigationLabel(): string
    {
        return __('ops.checkin');
    }

    public static function canAccess(): bool
    {
        return Gate::allows(StaffPermission::ManageAdda->value) || Gate::allows(StaffPermission::ModerateMessages->value);
    }

    public function getTitle(): string
    {
        return __('ops.checkin');
    }

    public function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        return [
            'events' => Adda::query()->whereIn('status', ['open', 'running', 'finished'])
                ->where('starts_at', '>=', now()->subDays(90))->orderByDesc('starts_at')->limit(100)->get(),
            'rows' => $this->event && Gate::allows(StaffPermission::ManageAdda->value)
                ? $this->attendance()->latest('a.id')->limit(80)->get() : collect(),
        ];
    }

    public function submit(AddaGate $gate): void
    {
        Gate::authorize(StaffPermission::ManageAdda->value);
        $this->validate(['event' => 'required|integer|min:1', 'qr' => 'nullable|string|max:1024',
            'nickname' => 'nullable|regex:/\A[a-z0-9_]{3,20}\z/']);
        $this->memberName = '';
        if (trim($this->qr) === '' && trim($this->nickname) === '') {
            $this->message = __('ops.invalid');

            return;
        }
        try {
            $result = $gate->checkIn(auth()->user(), $this->event, trim($this->qr) !== '' ? trim($this->qr) : null, trim($this->nickname));
            $this->message = __($result['already_checked'] ? 'ops.duplicate' : 'ops.checked');
            $this->memberName = $result['name'];
        } catch (HttpExceptionInterface|BadRequestException) {
            $this->message = __('ops.invalid');
        } finally {
            $this->qr = $this->nickname = '';
        }
    }

    public function setMode(string $state, AddaMode $mode): void
    {
        abort_unless(static::canAccess() && $this->event !== null, 403);
        $mode->override(auth()->user(), Adda::query()->findOrFail($this->event), $state);
        $this->message = __('ops.mode_saved');
    }

    public function export(): StreamedResponse
    {
        Gate::authorize(StaffPermission::ManageAdda->value);
        Gate::authorize(StaffPermission::ExportData->value);
        $event = Adda::query()->findOrFail($this->event);
        app(AuditLogger::class)->record('adda.attendance_exported', $event);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['Member ID', 'Nickname', 'Method', 'Checked at'], escape: '');
            foreach ($this->attendance()->lazyById(300, 'a.id', 'id') as $row) {
                fputcsv($out, [$row->user_id, $row->nickname, $row->method, $row->checked_at], escape: '');
            }
            fclose($out);
        }, 'attendance-'.$event->id.'.csv', ['Cache-Control' => 'no-store', 'Content-Type' => 'text/csv']);
    }

    private function attendance(): Builder
    {
        return DB::table('adda_attendance as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.adda_id', $this->event)->select(['a.id', 'a.user_id', 'u.nickname', 'a.method', 'a.checked_at']);
    }
}
