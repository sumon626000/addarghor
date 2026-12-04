<?php

namespace App\Filament\Pages;

use App\Enums\StaffPermission;
use App\Services\AuditLogger;
use App\Services\OperationsAnalytics;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OperationsPage extends Page
{
    protected string $view = 'filament.pages.operations';

    protected static ?string $slug = 'operations';

    public int $days = 30;

    public bool $requested = false;

    public static function getNavigationLabel(): string
    {
        return __('ops.operations');
    }

    public function getTitle(): string
    {
        return __('ops.operations');
    }

    public static function canAccess(): bool
    {
        return Gate::allows(StaffPermission::ManageSettings->value);
    }

    public function requestRun(string $type): void
    {
        Gate::authorize(StaffPermission::ManageSettings->value);
        abort_unless(in_array($type, ['backup', 'verify'], true), 422);
        DB::transaction(function () use ($type): void {
            DB::table('app_settings')->where('id', 1)->lockForUpdate()->first();
            if (DB::table('operations_runs')->where('kind', $type)->whereIn('status', ['queued', 'running'])->exists()) {
                return;
            }
            $id = DB::table('operations_runs')->insertGetId(['kind' => $type, 'status' => 'queued', 'created_at' => now()]);
            app(AuditLogger::class)->record('operations.requested', after: ['run_id' => $id, 'kind' => $type]);
        });
        $this->requested = true;
    }

    public function getViewData(): array
    {
        Gate::authorize(StaffPermission::ManageSettings->value);

        return ['report' => app(OperationsAnalytics::class)->summary(in_array($this->days, [7, 30, 90], true) ? $this->days : 30),
            'runs' => DB::table('operations_runs')->orderByDesc('id')->limit(40)->get()];
    }
}
