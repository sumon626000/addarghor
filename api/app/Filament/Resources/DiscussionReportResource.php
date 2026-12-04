<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Pages\ListDiscussionReports;
use App\Models\DiscussionGroup;
use App\Models\DiscussionReport;
use App\Services\AuditLogger;
use App\Services\DiscussionModeration;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DiscussionReportResource extends Resource
{
    protected static ?string $model = DiscussionReport::class;

    public static function getNavigationLabel(): string
    {
        return __('groups.reports');
    }

    public static function getPluralModelLabel(): string
    {
        return __('groups.reports');
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('message_id')->label(__('groups.message')),
            TextColumn::make('created_at')->dateTime()->sortable(),
            TextColumn::make('resolved_at')->label(__('groups.resolved'))->dateTime(),
        ])->defaultSort('id', 'desc')->recordActions([
            Action::make('review')->label(__('groups.review'))->schema([
                Textarea::make('message')->label(__('groups.message'))->disabled()->dehydrated(false),
                Textarea::make('reason')->label(__('groups.reason'))->disabled()->dehydrated(false),
            ])->fillForm(function (DiscussionReport $record): array {
                Gate::authorize('view', $record);
                app(AuditLogger::class)->record('group.report_viewed', $record);

                return ['message' => $record->message_snapshot, 'reason' => $record->reason];
            })->modalSubmitAction(false),
            Action::make('resolve')->label(__('groups.resolve'))->requiresConfirmation()
                ->visible(fn (DiscussionReport $record) => $record->resolved_at === null)
                ->action(fn (DiscussionReport $record) => self::handleReport($record, 'report_resolve')),
            Action::make('remove')->label(__('groups.hide_message'))->requiresConfirmation()->color('danger')
                ->visible(fn (DiscussionReport $record) => $record->resolved_at === null)
                ->action(fn (DiscussionReport $record) => self::handleReport($record, 'report_remove')),
        ]);
    }

    private static function handleReport(DiscussionReport $record, string $action): void
    {
        Gate::authorize('view', $record);
        $groupId = DB::table('discussion_messages')->where('id', $record->message_id)->value('group_id');
        $group = DiscussionGroup::query()->findOrFail($groupId);
        app(DiscussionModeration::class)->update(auth()->user(), $group, $action, $record->id);
    }

    public static function getPages(): array
    {
        return ['index' => ListDiscussionReports::route('/')];
    }
}
