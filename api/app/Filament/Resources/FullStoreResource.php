<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListFullProducts;
use App\Models\FullProduct;
use App\Models\LibraryBook;
use App\Services\AuditLogger;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FullStoreResource extends Resource
{
    protected static ?string $model = FullProduct::class;

    public static function getNavigationLabel(): string
    {
        return __('full.store');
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
            TextInput::make('code')->label(__('part14.code'))->required()->regex('/\Afull-[a-z0-9_-]{1,43}\z/')->unique(ignoreRecord: true),
            Select::make('type')->label(__('part14.kind'))->required()->live()->options([
                'emoji' => __('full.emoji'), 'book' => __('full.books'), 'bundle' => __('full.bundles'),
            ]),
            TextInput::make('title.bn')->label(__('part14.title').' · বাংলা')->required()->maxLength(160),
            TextInput::make('title.en')->label(__('part14.title').' · English')->required()->maxLength(160),
            Textarea::make('description.bn')->label(__('part14.body').' · বাংলা')->required()->maxLength(2000),
            Textarea::make('description.en')->label(__('part14.body').' · English')->required()->maxLength(2000),
            Select::make('section')->label(__('full.boxes'))->options(collect(FullProduct::BOXES)->mapWithKeys(fn ($box) => [$box => __('full.'.$box)])->all())
                ->visible(fn (Get $get) => $get('type') === 'emoji')->required(fn (Get $get) => $get('type') === 'emoji'),
            Textarea::make('license_note')->label(__('library.license_note'))->maxLength(4000)
                ->visible(fn (Get $get) => $get('type') === 'emoji')->required(fn (Get $get) => $get('type') === 'emoji'),
            FileUpload::make('art_path')->label(__('full.art'))->disk('local')->directory('full/emoji')->visibility('private')
                ->maxSize(340)->acceptedFileTypes(['image/webp'])->preventFilePathTampering()
                ->visible(fn (Get $get) => $get('type') === 'emoji'),
            Select::make('book_id')->label(__('library.title'))->options(fn () => LibraryBook::query()->orderByDesc('id')->limit(400)->get()
                ->mapWithKeys(fn ($book) => [$book->id => $book->title[app()->getLocale()]])->all())
                ->visible(fn (Get $get) => $get('type') === 'book')->required(fn (Get $get) => $get('type') === 'book'),
            TextInput::make('sample_pages')->label(__('full.sample'))->integer()->minValue(0)->maxValue(20)->default(0)
                ->visible(fn (Get $get) => $get('type') === 'book'),
            Select::make('components')->label(__('full.bundles'))->multiple()->maxItems(20)->options(fn () => FullProduct::query()
                ->whereIn('type', ['emoji', 'book'])->where('published', true)->orderByDesc('id')->limit(300)->pluck('code', 'id')->all())
                ->visible(fn (Get $get) => $get('type') === 'bundle')->required(fn (Get $get) => $get('type') === 'bundle'),
            TextInput::make('amount_minor')->label(__('full.poisha'))->required()->integer()->minValue(100)->maxValue(10000000),
            TextInput::make('offer_minor')->label(__('full.offer'))->integer()->minValue(100)->maxValue(10000000),
            DateTimePicker::make('offer_start')->label(__('community.starts_at'))->timezone('Asia/Dhaka'),
            DateTimePicker::make('offer_end')->label(__('ops.ends_at'))->timezone('Asia/Dhaka')->after('offer_start'),
            Toggle::make('published')->label(__('groups.published')),
        ];
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(self::fields())->using(fn (array $data) => self::save($data));
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable(),
            TextColumn::make('type'),
            TextColumn::make('amount_minor')->money('BDT', divideBy: 100),
            TextColumn::make('published')->badge(),
        ])->recordActions([EditAction::make()->schema(self::fields())
            ->mutateRecordDataUsing(fn (array $data, FullProduct $record) => $data + ['art_path' => $record->art_path, 'license_note' => $record->license_note])
            ->using(fn (FullProduct $record, array $data) => self::save($data, $record))]);
    }

    private static function save(array $data, ?FullProduct $record = null): FullProduct
    {
        Gate::authorize(StaffPermission::ManageSettings->value);

        return DB::transaction(function () use ($data, $record): FullProduct {
            $product = $record === null ? new FullProduct : FullProduct::query()->lockForUpdate()->findOrFail($record->id);
            if ($product->exists && ($product->type !== $data['type'] || $product->code !== $data['code']
                || $product->book_id !== (isset($data['book_id']) ? (int) $data['book_id'] : null))) {
                throw ValidationException::withMessages(['data.code' => __('full.immutable')]);
            }
            if ($data['type'] === 'emoji' && ! empty($data['published']) && (empty($data['art_path']) || empty($data['license_note']))) {
                throw ValidationException::withMessages(['data.art_path' => __('full.license_required')]);
            }
            if (isset($data['offer_minor']) && (empty($data['offer_start']) || empty($data['offer_end'])
                || $data['offer_minor'] >= $data['amount_minor'])) {
                throw ValidationException::withMessages(['data.offer_minor' => __('full.invalid_offer')]);
            }
            if ($data['type'] === 'book') {
                $book = LibraryBook::query()->lockForUpdate()->findOrFail($data['book_id']);
                abort_if(FullProduct::query()->where('book_id', $book->id)->where('id', '!=', $product->id ?? 0)->exists(), 409);
            }
            $product->fill($data)->save();
            app(AuditLogger::class)->record('full.product_saved', $product, after: ['published' => $product->published]);

            return $product;
        }, 3);
    }

    public static function getPages(): array
    {
        return ['index' => ListFullProducts::route('/')];
    }
}
