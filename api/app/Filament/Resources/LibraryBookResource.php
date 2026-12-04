<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Pages\ListLibraryBooks;
use App\Models\LibraryBook;
use App\Services\AuditLogger;
use App\Services\LibraryPdf;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class LibraryBookResource extends Resource
{
    protected static ?string $model = LibraryBook::class;

    public static function getNavigationLabel(): string
    {
        return __('library.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('library.title');
    }

    private static function fields(): array
    {
        return [
            TextInput::make('title.bn')->label(__('library.name').' · বাংলা')->required()->maxLength(160),
            TextInput::make('title.en')->label(__('library.name').' · English')->required()->maxLength(160),
            Textarea::make('description.bn')->label(__('library.description').' · বাংলা')->required()->maxLength(4000),
            Textarea::make('description.en')->label(__('library.description').' · English')->required()->maxLength(4000),
            TextInput::make('author')->label(__('library.author'))->required()->maxLength(160),
            TextInput::make('category')->label(__('library.category'))->required()->maxLength(70),
            Select::make('license_source')->label(__('library.license'))->required()
                ->options(collect(['own', 'public_domain', 'royalty_free', 'permission'])
                    ->mapWithKeys(fn ($value) => [$value => __('library.'.$value)])->all()),
            Textarea::make('license_note')->label(__('library.license_note'))->required()->maxLength(4000),
            DateTimePicker::make('publish_at')->label(__('library.publish_at'))->timezone('Asia/Dhaka'),
            Toggle::make('members_only')->label(__('library.members_only'))->default(true),
            Toggle::make('offline_allowed')->label(__('library.offline')),
            Toggle::make('pinned')->label(__('library.pinned')),
        ];
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(self::fields())->using(fn (array $data) => self::persist($data));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title.'.app()->getLocale())->label(__('library.name')),
            TextColumn::make('category')->label(__('library.category'))->searchable(),
            TextColumn::make('publish_at')->label(__('library.publish_at'))->dateTime(timezone: 'Asia/Dhaka'),
            TextColumn::make('removed_at')->label(__('library.takedown'))->dateTime(timezone: 'Asia/Dhaka'),
            TextColumn::make('editions_count')->label(__('library.editions'))->counts('editions'),
        ])->recordActions([
            EditAction::make()->schema(self::fields())->using(fn (LibraryBook $record, array $data) => self::persist($data, $record)),
            Action::make('upload')->label(__('library.upload'))->schema([
                TextInput::make('label')->label(__('library.edition'))->required()->maxLength(100),
                FileUpload::make('pdf')->label(__('library.pdf'))->required()->acceptedFileTypes(['application/pdf'])
                    ->maxSize(25600)->storeFiles(false)->previewable(false),
            ])->action(fn (LibraryBook $record, array $data) => self::upload($record, $data)),
            Action::make('editionState')->label(__('library.editions'))->schema(fn (LibraryBook $record) => [
                Select::make('edition')->label(__('library.edition'))->required()
                    ->options($record->editions()->orderBy('id')->pluck('label', 'id')->all()),
                Toggle::make('active')->label(__('library.active')),
            ])->action(function (LibraryBook $record, array $data): void {
                Gate::authorize('update', $record);
                DB::transaction(function () use ($record, $data): void {
                    $edition = $record->editions()->lockForUpdate()->findOrFail($data['edition']);
                    $edition->update(['active' => $data['active']]);
                    app(AuditLogger::class)->record('library.edition_status', $edition, after: ['active' => $data['active']]);
                });
            }),
            Action::make('takedown')->label(__('library.takedown'))->requiresConfirmation()->color('danger')
                ->visible(fn (LibraryBook $record) => $record->removed_at === null)->action(function (LibraryBook $record): void {
                    Gate::authorize('update', $record);
                    DB::transaction(function () use ($record): void {
                        $record->forceFill(['removed_at' => now()])->save();
                        app(AuditLogger::class)->record('library.takedown', $record);
                    });
                }),
        ]);
    }

    private static function persist(array $data, ?LibraryBook $record = null): LibraryBook
    {
        Gate::authorize($record === null ? 'create' : 'update', $record ?? LibraryBook::class);

        return DB::transaction(function () use ($record, $data): LibraryBook {
            $book = $record === null ? new LibraryBook : LibraryBook::query()->lockForUpdate()->findOrFail($record->id);
            $before = $book->getAttributes();
            $book->fill($data)->save();
            app(AuditLogger::class)->record('library.book_saved', $book, $before, $book->getAttributes());

            return $book;
        });
    }

    private static function upload(LibraryBook $book, array $data): void
    {
        Gate::authorize('update', $book);
        $file = $data['pdf'];
        if (! $file instanceof TemporaryUploadedFile || $file->getMimeType() !== 'application/pdf') {
            throw ValidationException::withMessages(['data.pdf' => __('library.invalid_pdf')]);
        }
        $disk = Storage::disk('local');
        $path = $disk->putFileAs('library/source', $file, Str::uuid().'.pdf');
        abort_unless(is_string($path), 503);
        try {
            $pages = app(LibraryPdf::class)->pages($disk->path($path));
            DB::transaction(function () use ($book, $data, $path, $pages): void {
                $edition = $book->editions()->create(['label' => $data['label'], 'path' => $path, 'page_count' => $pages, 'active' => true]);
                app(AuditLogger::class)->record('library.edition_added', $edition, after: ['pages' => $pages]);
            });
        } catch (Throwable $error) {
            $disk->delete($path);
            throw $error;
        }
    }

    public static function getPages(): array
    {
        return ['index' => ListLibraryBooks::route('/')];
    }
}
