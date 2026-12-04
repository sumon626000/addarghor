<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListSupportTickets;
use App\Models\LibraryBook;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MemberNotices;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SupportTicketsResource extends Resource
{
    protected static ?string $model = SupportTicket::class;

    public static function canViewAny(): bool
    {
        return Gate::allows(StaffPermission::ManageMembers->value);
    }

    public static function getNavigationLabel(): string
    {
        return __('part14.tickets');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('subject')->label(__('part14.title'))->searchable(),
            TextColumn::make('kind')->label(__('part14.kind'))->formatStateUsing(fn ($v) => __('part14.'.$v)),
            TextColumn::make('status')->label(__('groups.decision'))->formatStateUsing(fn ($v) => __('part14.'.$v))->badge(),
            TextColumn::make('priority')->label(__('part14.priority'))->formatStateUsing(fn ($v) => __('part14.'.$v)),
        ])->filters([SelectFilter::make('kind')->options(self::options(SupportTicket::KINDS))])
            ->defaultSort('updated_at', 'desc')->recordActions([
                Action::make('reply')->label(__('part14.reply'))->schema([
                    Textarea::make('conversation')->label(__('part14.body'))->disabled(),
                    Select::make('status')->label(__('groups.decision'))->options(self::options(SupportTicket::STATUSES))->required(),
                    Select::make('priority')->label(__('part14.priority'))->options(self::options(['normal', 'urgent']))->required(),
                    Select::make('assigned_to')->label(__('part14.assigned'))->searchable()
                        ->options(fn () => User::query()->whereHas('role', fn ($q) => $q->whereIn('name', ['admin', 'super_admin']))
                            ->orderBy('name')->limit(150)->pluck('name', 'id')->all()),
                    TextInput::make('tag')->label(__('part14.tag'))->maxLength(50),
                    Select::make('canned')->label(__('part14.canned'))->options(self::options(['acknowledged', 'need_details'])),
                    Textarea::make('body')->label(__('part14.reply'))->maxLength(6000),
                ])->fillForm(function (SupportTicket $record): array {
                    abort_unless(self::canViewAny(), 403);
                    app(AuditLogger::class)->record('support.ticket_opened', $record);
                    $history = DB::table('support_replies')->where('ticket_id', $record->id)->latest('id')->limit(30)->pluck('body')->reverse();

                    return $record->only(['status', 'priority', 'assigned_to', 'tag']) + [
                        'conversation' => collect([$record->body])->concat($history)->implode("\n\n"),
                    ];
                })->action(fn (SupportTicket $record, array $data) => self::reply($record, $data)),
                Action::make('takeDownBook')->label(__('library.takedown'))->color('danger')->requiresConfirmation()
                    ->visible(fn (SupportTicket $record) => $record->kind === 'copyright' && $record->book_id !== null
                        && Gate::allows(StaffPermission::ManageContent->value))
                    ->action(function (SupportTicket $record): void {
                        abort_unless(self::canViewAny() && $record->kind === 'copyright' && Gate::allows(StaffPermission::ManageContent->value), 403);
                        DB::transaction(function () use ($record): void {
                            $book = LibraryBook::query()->lockForUpdate()->findOrFail($record->book_id);
                            if ($book->removed_at === null) {
                                $book->forceFill(['removed_at' => now()])->save();
                                app(AuditLogger::class)->record('support.copyright_takedown', $book, after: ['ticket_id' => $record->id]);
                            }
                        });
                    }),
            ]);
    }

    private static function reply(SupportTicket $record, array $data): void
    {
        abort_unless(self::canViewAny(), 403);
        DB::transaction(function () use ($record, $data): void {
            $ticket = SupportTicket::query()->lockForUpdate()->findOrFail($record->id);
            $assignee = isset($data['assigned_to']) ? User::query()->find($data['assigned_to']) : null;
            if (isset($data['assigned_to']) && ! $assignee?->hasPermissionTo(StaffPermission::ManageMembers)) {
                throw ValidationException::withMessages(['data.assigned_to' => __('groups.capacity_conflict')]);
            }
            $ticket->fill(collect($data)->only(['status', 'priority', 'assigned_to', 'tag'])->all())->save();
            $body = trim($data['body'] ?? '');
            if ($body === '' && in_array($data['canned'] ?? null, ['acknowledged', 'need_details'], true)) {
                $language = User::query()->whereKey($ticket->user_id)->value('language') === 'bn' ? 'bn' : 'en';
                $body = __('part14.'.$data['canned'], locale: $language);
            }
            if ($body !== '') {
                $id = DB::table('support_replies')->insertGetId(['ticket_id' => $ticket->id, 'staff_id' => auth()->id(),
                    'body' => $body, 'created_at' => now()]);
                app(MemberNotices::class)->record($ticket->user_id, 'support_reply', 'support-reply:'.$id, $ticket->id);
            }
            app(AuditLogger::class)->record('support.ticket_updated', $ticket, after: ['status' => $ticket->status]);
        }, 3);
    }

    private static function options(array $items): array
    {
        return collect($items)->mapWithKeys(fn ($v) => [$v => __('part14.'.$v)])->all();
    }

    public static function getPages(): array
    {
        return ['index' => ListSupportTickets::route('/')];
    }
}
