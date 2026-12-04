<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListAppReleases;
use App\Models\AppRelease;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AppReleaseResource extends Resource
{
    protected static ?string $model = AppRelease::class;

    public static function getNavigationLabel(): string
    {
        return __('ops.releases');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(StaffPermission::ManageSettings->value);
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    private static function fields(): array
    {
        return [
            Select::make('channel')->label(__('ops.channel'))->options(['direct' => 'Direct', 'play' => 'Play'])->live()->required(),
            TextInput::make('version_code')->label(__('ops.version_code'))->integer()->minValue(1)->maxValue(2147483647)->required(),
            TextInput::make('minimum_code')->label(__('ops.minimum'))->integer()->minValue(1)->maxValue(2147483647)->required()->default(1),
            TextInput::make('version_name')->label(__('ops.version_name'))->required()->maxLength(40),
            Select::make('rollout')->label(__('ops.rollout'))->options([10 => '10%', 50 => '50%', 100 => '100%'])->default(10)->required(),
            Textarea::make('notes.bn')->label(__('ops.notes').' · বাংলা')->required()->maxLength(6000),
            Textarea::make('notes.en')->label(__('ops.notes').' · English')->required()->maxLength(6000),
            FileUpload::make('apk_path')->label('APK')->disk('local')->directory('updates/direct')->visibility('private')
                ->previewable(false)->maxSize(204800)->acceptedFileTypes(['application/vnd.android.package-archive', 'application/zip'])
                ->preventFilePathTampering()->visible(fn (Get $get) => $get('channel') === 'direct')
                ->required(fn (Get $get) => $get('channel') === 'direct'),
            DateTimePicker::make('published_at')->label(__('part14.published_at'))->timezone('Asia/Dhaka'),
        ];
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(self::fields())->using(fn (array $data) => self::persist($data));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('channel')->label(__('ops.channel')),
            TextColumn::make('version_code')->label(__('ops.version_code'))->sortable(),
            TextColumn::make('rollout')->label(__('ops.rollout')),
            TextColumn::make('sha256')->label('SHA-256')->limit(14)->copyable(),
            TextColumn::make('published_at')->label(__('part14.published_at'))->dateTime(),
        ])->defaultSort('version_code', 'desc')->recordActions([
            EditAction::make()->schema(self::fields())
                ->mutateRecordDataUsing(fn (array $data, AppRelease $record) => $data + ['apk_path' => $record->apk_path])
                ->using(fn (AppRelease $record, array $data) => self::persist($data, $record)),
            Action::make('rollback')->label(__('ops.rollback'))->requiresConfirmation()->action(function (AppRelease $record): void {
                Gate::authorize(StaffPermission::ManageSettings->value);
                DB::transaction(function () use ($record): void {
                    $current = AppRelease::query()->lockForUpdate()->findOrFail($record->id);
                    $current->update(['published_at' => null]);
                    app(AuditLogger::class)->record('release.withdrawn', $current);
                });
            }),
        ]);
    }

    private static function persist(array $data, ?AppRelease $record = null): AppRelease
    {
        Gate::authorize(StaffPermission::ManageSettings->value);

        return DB::transaction(function () use ($data, $record): AppRelease {
            $release = $record === null ? new AppRelease : AppRelease::query()->lockForUpdate()->findOrFail($record->id);
            if ((int) $data['minimum_code'] > (int) $data['version_code']
                || ($release->exists && ($release->channel !== $data['channel'] || $release->version_code !== (int) $data['version_code']))) {
                throw ValidationException::withMessages(['data.version_code' => __('ops.invalid_release')]);
            }
            $path = $data['channel'] === 'direct' ? ($data['apk_path'] ?? null) : null;
            $disk = Storage::disk('local');
            if ($data['channel'] === 'direct' && (! is_string($path) || ! str_starts_with($path, 'updates/direct/') || ! $disk->exists($path))) {
                throw ValidationException::withMessages(['data.apk_path' => __('ops.invalid_release')]);
            }
            $checksum = $path === null ? null : hash_file('sha256', $disk->path($path));
            if ($path !== null && $checksum === false) {
                throw ValidationException::withMessages(['data.apk_path' => __('ops.invalid_release')]);
            }
            if ($release->exists && $release->sha256 !== $checksum) {
                throw ValidationException::withMessages(['data.apk_path' => __('ops.invalid_release')]);
            }
            $release->fill($data)->forceFill(['apk_path' => $path, 'sha256' => $checksum])->save();
            app(AuditLogger::class)->record('release.saved', $release, after: ['code' => $release->version_code, 'channel' => $release->channel]);

            return $release;
        }, 3);
    }

    public static function getPages(): array
    {
        return ['index' => ListAppReleases::route('/')];
    }
}
