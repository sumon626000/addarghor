<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListMusicTracks;
use App\Models\MusicTrack;
use App\Services\AuditLogger;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MusicTracksResource extends Resource
{
    protected static ?string $model = MusicTrack::class;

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
        return __('part14.MusicTracks');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    private static function fields(): array
    {
        return [
            TextInput::make('title.bn')->label(__('part14.title').' · বাংলা')->required()->maxLength(160),
            TextInput::make('title.en')->label(__('part14.title').' · English')->required()->maxLength(160),
            TextInput::make('artist')->label(__('part14.artist'))->required()->maxLength(160),
            TextInput::make('category')->label(__('part14.category'))->required()->maxLength(80),
            Select::make('license_source')->label(__('library.license'))->required()
                ->options(collect(['own', 'public_domain', 'royalty_free', 'permission'])->mapWithKeys(fn ($v) => [$v => __('library.'.$v)])->all()),
            Textarea::make('license_note')->label(__('library.license_note'))->required()->maxLength(4000),
            FileUpload::make('audio_path')->label(__('part14.audio'))->required()->disk('local')->directory('music/tracks')
                ->visibility('private')->acceptedFileTypes(['audio/mpeg'])->maxSize(12288)->previewable(false)->preventFilePathTampering(),
            DateTimePicker::make('published_at')->label(__('part14.published_at'))->timezone('Asia/Dhaka'),
            DateTimePicker::make('rights_end_at')->label(__('part14.rights_end_at'))->timezone('Asia/Dhaka'),
        ];
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(self::fields())->using(fn (array $data) => self::saveRecord($data));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title.'.app()->getLocale())->label(__('part14.title')),
            TextColumn::make('artist')->label(__('part14.artist')),
            TextColumn::make('published_at')->label(__('part14.published_at')),
        ])->defaultSort('id', 'desc')->recordActions([
            EditAction::make()->schema(self::fields())->using(fn (MusicTrack $record, array $data) => self::saveRecord($data, $record)),
            Action::make('takedown')->label(__('library.takedown'))->requiresConfirmation()
                ->action(function (MusicTrack $record): void {
                    abort_unless(self::canEdit($record), 403);
                    DB::transaction(function () use ($record): void {
                        $record->update(['published_at' => null]);
                        app(AuditLogger::class)->record('music.takedown', $record);
                    });
                }),
        ]);
    }

    private static function saveRecord(array $data, ?MusicTrack $record = null): MusicTrack
    {
        abort_unless($record === null ? self::canCreate() : self::canEdit($record), 403);

        return DB::transaction(function () use ($data, $record): MusicTrack {
            $current = $record === null ? new MusicTrack : MusicTrack::query()->lockForUpdate()->findOrFail($record->id);
            abort_if($record !== null && ! self::canEdit($current), 403);
            $before = $current->getAttributes();

            $current->fill($data)->save();

            app(AuditLogger::class)->record('MusicTracks.saved', $current, $before, $current->getAttributes());

            return $current;
        });
    }

    public static function getPages(): array
    {
        return ['index' => ListMusicTracks::route('/')];
    }
}
