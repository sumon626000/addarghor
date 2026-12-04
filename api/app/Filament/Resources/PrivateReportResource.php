<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Pages\ListPrivateReports;
use App\Models\PrivateReport;
use App\Services\AuditLogger;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PrivateReportResource extends Resource
{
    protected static ?string $model = PrivateReport::class;

    public static function getNavigationLabel(): string
    {
        return __('groups.private_reports');
    }

    public static function getPluralModelLabel(): string
    {
        return __('groups.private_reports');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('created_at')->dateTime()->sortable(),
            TextColumn::make('resolved_at')->label(__('groups.resolved'))->dateTime(),
        ])->defaultSort('id', 'desc')->recordActions([
            Action::make('review')->label(__('groups.review'))->schema([
                Textarea::make('message')->label(__('groups.message'))->disabled()->dehydrated(false),
                Textarea::make('reason')->label(__('groups.reason'))->disabled()->dehydrated(false),
            ])->fillForm(function (PrivateReport $record): array {
                Gate::authorize('view', $record);
                app(AuditLogger::class)->record('private_chat.report_viewed', $record);

                return ['message' => $record->snapshot, 'reason' => $record->reason];
            })->modalSubmitAction(false),
            Action::make('resolve')->label(__('groups.resolve'))->requiresConfirmation()
                ->visible(fn (PrivateReport $record) => $record->resolved_at === null)
                ->action(fn (PrivateReport $record) => self::resolve($record, false)),
            Action::make('remove')->label(__('groups.hide_message'))->requiresConfirmation()->color('danger')
                ->visible(fn (PrivateReport $record) => $record->resolved_at === null && $record->message_id !== null)
                ->action(fn (PrivateReport $record) => self::resolve($record, true)),
        ]);
    }

    private static function resolve(PrivateReport $record, bool $remove): void
    {
        Gate::authorize('view', $record);
        DB::transaction(function () use ($record, $remove): void {
            $report = PrivateReport::query()->lockForUpdate()->findOrFail($record->id);
            if ($report->resolved_at !== null) {
                return;
            }
            if ($remove && $report->message_id !== null) {
                DB::table('private_messages')->where('id', $report->message_id)->whereNull('deleted_at')
                    ->update(['deleted_at' => now(), 'body' => '']);
            }
            $report->forceFill(['resolved_at' => now()])->save();
            app(AuditLogger::class)->record($remove ? 'private_chat.message_removed' : 'private_chat.report_resolved', $report);
        }, 3);
    }

    public static function getPages(): array
    {
        return ['index' => ListPrivateReports::route('/')];
    }
}
