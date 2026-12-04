<?php

namespace App\Filament\Resources\Members;

use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Members\Pages\ViewMember;
use App\Models\User;
use App\Services\MemberAdministration;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MemberResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'members';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('members.title');
    }

    public static function getModelLabel(): string
    {
        return __('members.member');
    }

    public static function getPluralModelLabel(): string
    {
        return __('members.title');
    }

    public static function getEloquentQuery(): Builder
    {
        return MemberAdministration::members();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('members.name'))->searchable()->sortable()
                    ->placeholder(__('members.profile_pending')),
                TextColumn::make('nickname')->label(__('members.nickname'))->searchable()->sortable()
                    ->placeholder('—'),
                TextColumn::make('phone')->label(__('members.phone'))
                    ->formatStateUsing(fn (?string $state): ?string => MemberAdministration::maskedPhone($state))->placeholder('—')
                    ->searchable(query: fn (Builder $query, string $search): Builder => Gate::allows('create', User::class)
                        ? $query->where('phone', 'like', '%'.preg_replace('/[^+0-9]/', '', $search).'%')
                            ->whereRaw('length(?) > 0', [preg_replace('/[^0-9]/', '', $search)])
                        : $query->whereRaw('1 = 0')),
                TextColumn::make('account_status')->label(__('members.status'))->badge()
                    ->formatStateUsing(fn (string $state): string => __('members.status_'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success', 'suspended' => 'warning', default => 'danger',
                    }),
                TextColumn::make('member_access_until')->label(__('members.access_until'))
                    ->dateTime()->sortable()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('state')->label(__('members.status'))->options([
                    'active' => __('members.status_active'),
                    'expired' => __('members.status_expired'),
                    'suspended' => __('members.status_suspended'),
                    'banned' => __('members.status_banned'),
                ])->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                    'expired' => $query->where('account_status', 'active')->where('member_access_until', '<=', now()),
                    'active' => $query->where('account_status', 'active')->where(fn (Builder $access): Builder => $access
                        ->whereNull('member_access_until')->orWhere('member_access_until', '>', now())),
                    'suspended', 'banned' => $query->where('account_status', $data['value']),
                    default => $query,
                }),
            ])
            ->recordActions([ViewAction::make()])
            ->defaultSort('id', 'desc')
            ->paginated([20, 50])
            ->defaultPaginationPageOption(20)
            ->emptyStateHeading(__('members.empty'));
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('members.profile'))->columns(2)->schema([
                TextEntry::make('name')->label(__('members.name'))->placeholder(__('members.profile_pending')),
                TextEntry::make('nickname')->label(__('members.nickname'))->placeholder('—'),
                TextEntry::make('phone')->label(__('members.phone'))
                    ->formatStateUsing(fn (?string $state): ?string => MemberAdministration::maskedPhone($state))->placeholder('—'),
                TextEntry::make('account_status')->label(__('members.status'))
                    ->formatStateUsing(fn (string $state): string => __('members.status_'.$state)),
                TextEntry::make('account_reason')->label(__('members.reason'))->placeholder('—'),
                TextEntry::make('member_access_until')->label(__('members.access_until'))->dateTime()->placeholder('—'),
                TextEntry::make('sessions')->label(__('members.devices'))
                    ->state(fn (User $record): int => DB::table('member_sessions')->where('user_id', $record->id)
                        ->where('refresh_expires_at', '>', now())->count())
                    ->visible(fn (User $record): bool => Gate::allows('update', $record)),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembers::route('/'),
            'view' => ViewMember::route('/{record}'),
        ];
    }
}
