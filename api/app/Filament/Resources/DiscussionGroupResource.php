<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Filament\Resources\Pages\ListDiscussionGroups;
use App\Models\DiscussionGroup;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DiscussionAccess;
use App\Services\DiscussionModeration;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DiscussionGroupResource extends Resource
{
    protected static ?string $model = DiscussionGroup::class;

    public static function getNavigationLabel(): string
    {
        return __('groups.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('groups.title');
    }

    private static function fields(): array
    {
        return [
            TextInput::make('title.bn')->label(__('groups.name').' · বাংলা')->required()->maxLength(120),
            TextInput::make('title.en')->label(__('groups.name').' · English')->required()->maxLength(120),
            Textarea::make('description.bn')->label(__('groups.description').' · বাংলা')->required()->maxLength(2000),
            Textarea::make('description.en')->label(__('groups.description').' · English')->required()->maxLength(2000),
            TextInput::make('capacity')->label(__('groups.capacity'))->required()->integer()->minValue(20)->maxValue(200)->default(50),
            Toggle::make('published')->label(__('groups.published'))->default(true),
        ];
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(self::fields())->using(fn (array $data) => self::persist($data));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title.'.app()->getLocale())->label(__('groups.name')),
            TextColumn::make('capacity')->label(__('groups.capacity')),
            TextColumn::make('members_count')->label(__('groups.members'))->counts(['members' => fn ($query) => $query->where('discussion_members.status', 'approved')]),
            TextColumn::make('slow_seconds')->label(__('groups.slow')),
            TextColumn::make('published')->label(__('groups.published'))->formatStateUsing(fn ($value) => __('groups.'.($value ? 'yes' : 'no'))),
        ])->recordActions([
            EditAction::make()->schema(self::fields())->using(fn (DiscussionGroup $record, array $data) => self::persist($data, $record)),
            Action::make('joinRequests')->label(__('groups.requests'))->visible(fn () => Gate::allows(StaffPermission::ManageGroups->value))
                ->schema(fn (DiscussionGroup $record) => [
                    Select::make('member')->label(__('groups.members'))->searchable()->required()
                        ->getSearchResultsUsing(fn (string $search) => $record->members()
                            ->wherePivotIn('status', ['pending', 'approved'])->where('nickname', 'like', '%'.$search.'%')
                            ->limit(30)->pluck('nickname', 'users.id')->all())
                        ->getOptionLabelUsing(fn ($id) => $record->members()->where('users.id', $id)->value('nickname')),
                    Select::make('status')->label(__('groups.decision'))->required()->options(
                        collect(['approved', 'rejected', 'removed'])->mapWithKeys(fn ($state) => [$state => __('groups.'.$state)])->all()
                    ),
                ])->action(fn (DiscussionGroup $record, array $data) => app(DiscussionAccess::class)->decide($record, (int) $data['member'], $data['status'], auth()->user())),
            Action::make('addMember')->label(__('groups.add_member'))->visible(fn () => Gate::allows(StaffPermission::ManageGroups->value))
                ->schema([
                    Select::make('member')->label(__('groups.members'))->searchable()->required()
                        ->getSearchResultsUsing(fn (string $search) => User::query()->whereNotNull('nickname')->where('account_status', 'active')
                            ->whereHas('role', fn ($role) => $role->where('name', StaffRole::Member->value))
                            ->where('nickname', 'like', '%'.$search.'%')->limit(30)->pluck('nickname', 'id')->all())
                        ->getOptionLabelUsing(fn ($id) => User::query()->whereKey($id)->value('nickname')),
                ])->action(fn (DiscussionGroup $record, array $data) => self::addMember($record, (int) $data['member'])),
            Action::make('moderate')->label(__('groups.moderation'))->schema([
                Select::make('action')->label(__('groups.decision'))->required()->options(
                    collect(['mute', 'slow', 'pin'])->mapWithKeys(fn ($action) => [$action => __('groups.'.$action)])->all()
                ),
                TextInput::make('reference')->label(__('groups.reference'))->integer()->minValue(1),
                TextInput::make('duration')->label(__('groups.duration'))->integer()->minValue(0)->maxValue(600)->default(0),
            ])->action(fn (DiscussionGroup $record, array $data) => app(DiscussionModeration::class)
                ->update(auth()->user(), $record, $data['action'], isset($data['reference']) ? (int) $data['reference'] : null,
                    (int) ($data['duration'] ?? 0))),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDiscussionGroups::route('/')];
    }

    private static function persist(array $data, ?DiscussionGroup $record = null): DiscussionGroup
    {
        Gate::authorize($record === null ? 'create' : 'update', $record ?? DiscussionGroup::class);

        return DB::transaction(function () use ($data, $record): DiscussionGroup {
            $group = $record === null ? new DiscussionGroup : DiscussionGroup::query()->lockForUpdate()->findOrFail($record->id);
            $before = $group->getAttributes();
            if ($group->exists && $group->members()->wherePivot('status', 'approved')->count() > $data['capacity']) {
                throw ValidationException::withMessages(['data.capacity' => __('groups.capacity_conflict')]);
            }
            $group->fill($data)->save();
            app(AuditLogger::class)->record('group.saved', $group, $before, $group->getAttributes());

            return $group;
        });
    }

    private static function addMember(DiscussionGroup $record, int $member): void
    {
        Gate::authorize(StaffPermission::ManageGroups->value);
        $user = User::query()->findOrFail($member);
        abort_unless($user->hasRole(StaffRole::Member) && $user->account_status === 'active' && $user->nickname !== null, 422);
        DB::transaction(function () use ($record, $member): void {
            $group = DiscussionGroup::query()->lockForUpdate()->findOrFail($record->id);
            $access = app(DiscussionAccess::class);
            if ($access->entries($group, $member)->value('status') === 'approved') {
                return;
            }
            abort_if($access->entries($group)->where('status', 'approved')->count() >= $group->capacity, 409);
            DB::table('discussion_members')->upsert([['group_id' => $group->id, 'user_id' => $member,
                'status' => 'approved', 'created_at' => now(), 'updated_at' => now()]], ['group_id', 'user_id'], ['status', 'updated_at']);
            app(AuditLogger::class)->record('group.member_added', $group, after: ['member_id' => $member]);
        }, 3);
    }
}
