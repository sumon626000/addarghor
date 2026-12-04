<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListMusicPlaylists;
use App\Models\MusicPlaylist;
use App\Models\MusicTrack;
use App\Services\AuditLogger;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MusicPlaylistsResource extends Resource
{
    protected static ?string $model = MusicPlaylist::class;

    public static function canViewAny(): bool
    {
        return Gate::allows(StaffPermission::ManageContent->value);
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function getNavigationLabel(): string
    {
        return __('part14.MusicPlaylists');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    private static function fields(): array
    {
        return [
            TextInput::make('name')->label(__('part14.title'))->required()->maxLength(120),
            Toggle::make('published')->label(__('groups.published')),
            Select::make('tracks')->label(__('part14.MusicTracks'))->multiple()->reorderable()->maxItems(100)
                ->options(fn () => MusicTrack::query()->playable()->orderBy('artist')->limit(500)->get()
                    ->mapWithKeys(fn ($track) => [$track->id => $track->artist.' · '.($track->title[app()->getLocale()] ?? $track->title['en'])])->all()),
        ];
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(self::fields())->using(fn (array $data) => self::saveRecord($data));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('part14.title')),
        ])->defaultSort('id', 'desc')->recordActions([
            EditAction::make()->schema(self::fields())->mutateRecordDataUsing(fn (array $data, MusicPlaylist $record) => $data + ['tracks' => $record->tracks()->pluck('music_tracks.id')->all()])->using(fn (MusicPlaylist $record, array $data) => self::saveRecord($data, $record)),

        ]);
    }

    private static function saveRecord(array $data, ?MusicPlaylist $record = null): MusicPlaylist
    {
        abort_unless($record === null ? self::canCreate() : self::canEdit($record), 403);

        return DB::transaction(function () use ($data, $record): MusicPlaylist {
            $current = $record === null ? new MusicPlaylist : MusicPlaylist::query()->lockForUpdate()->findOrFail($record->id);
            abort_if($record !== null && ! self::canEdit($current), 403);
            $before = $current->getAttributes();

            abort_if($current->user_id !== null, 403);
            $tracks = $data['tracks'] ?? [];
            unset($data['tracks']);
            $current->fill($data)->save();
            $current->replaceTracks($tracks);
            app(AuditLogger::class)->record('MusicPlaylists.saved', $current, $before, $current->getAttributes());

            return $current;
        });
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNull('user_id');
    }

    public static function getPages(): array
    {
        return ['index' => ListMusicPlaylists::route('/')];
    }
}
