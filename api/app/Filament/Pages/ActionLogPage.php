<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\User;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ActionLogPage extends Page
{
    protected static ?string $slug = 'action-log';

    protected string $view = 'filament.pages.action-log';

    protected static \BackedEnum|string|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 99;

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', AuditLog::class);
    }

    public static function getNavigationLabel(): string|Htmlable
    {
        return __('admin.action_log');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.action_log');
    }

    public function getRecords(): LengthAwarePaginator
    {
        $filters = Validator::make(request()->query(), [
            'staff' => ['nullable', 'integer', 'min:1', 'exists:audit_logs,staff_user_id'],
            'action' => ['nullable', 'string', 'max:100', Rule::in($this->getAvailableActions()->all())],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ])->validate();

        $query = AuditLog::query()
            ->with('staffUser')
            ->latest('created_at');

        if (isset($filters['staff'])) {
            $query->where('staff_user_id', $filters['staff']);
        }

        if (isset($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (isset($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (isset($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->paginate(25);
    }

    public function getStaff(): Collection
    {
        return User::query()
            ->whereHas('auditLogs')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function getAvailableActions(): Collection
    {
        return AuditLog::query()
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
    }

    public function getActionLabel(string $action): string
    {
        $key = 'admin.action_'.str_replace('.', '_', $action);

        return Lang::has($key) ? __($key) : $action;
    }

    public function getActorLabel(AuditLog $record): string
    {
        if ($record->staffUser !== null) {
            return $record->staffUser->name;
        }

        return match ($record->actor_name) {
            'Console operator' => __('admin.console_operator'),
            'System' => __('admin.system'),
            default => $record->actor_name,
        };
    }
}
