<?php

namespace App\Filament\Resources\Packages;

use App\Filament\Resources\Packages\Pages\ListPackages;
use App\Models\MembershipPackage;
use App\Services\AuditLogger;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PackageResource extends Resource
{
    protected static ?string $model = MembershipPackage::class;

    protected static ?string $slug = 'packages';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 51;

    public static function getNavigationLabel(): string
    {
        return __('packages.title');
    }

    public static function getModelLabel(): string
    {
        return __('packages.package');
    }

    public static function getPluralModelLabel(): string
    {
        return __('packages.title');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('packages.code'))->required()->maxLength(48)
                ->regex('/\A[a-z0-9][a-z0-9-]*\z/')->unique(ignoreRecord: true)
                ->disabled(fn (?MembershipPackage $record): bool => $record !== null),
            Select::make('kind')->label(__('packages.kind'))->required()->live()
                ->options(collect(MembershipPackage::KINDS)->mapWithKeys(fn ($kind) => [$kind => __('packages.'.$kind)])->all())
                ->disabled(fn (?MembershipPackage $record): bool => $record !== null),
            TextInput::make('name_bn')->label(__('packages.name_bn'))->required()->maxLength(120),
            TextInput::make('name_en')->label(__('packages.name_en'))->required()->maxLength(120),
            Textarea::make('description_bn')->label(__('packages.description_bn'))->required()->maxLength(1000),
            Textarea::make('description_en')->label(__('packages.description_en'))->required()->maxLength(1000),
            TextInput::make('price_bdt')->label(__('packages.price'))->integer()->minValue(0)->maxValue(1000000)->required(),
            TextInput::make('sort_order')->label(__('packages.sort'))->integer()->minValue(0)->maxValue(30000)->default(0)->required(),
            TextInput::make('duration_months')->label(__('packages.months'))->integer()->minValue(1)->maxValue(120)
                ->visible(fn (Get $get) => $get('kind') === 'membership')->required(),
            TextInput::make('booking_total')->label(__('packages.total'))->integer()->minValue(1)->maxValue(120)
                ->visible(fn (Get $get) => $get('kind') === 'membership')->required(),
            TextInput::make('booking_per_month')->label(__('packages.monthly'))->integer()->minValue(1)->maxValue(120)
                ->visible(fn (Get $get) => $get('kind') === 'membership')->required(),
            Toggle::make('includes_registration')->label(__('packages.includes_registration'))
                ->visible(fn (Get $get) => $get('kind') === 'membership'),
            Toggle::make('published')->label(__('packages.published'))->helperText(__('packages.publish_hint'))->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make(app()->getLocale() === 'bn' ? 'name_bn' : 'name_en')
                ->label(__('packages.package'))->searchable()->sortable(),
            TextColumn::make('kind')->label(__('packages.kind'))->formatStateUsing(fn (string $state) => __('packages.'.$state)),
            TextColumn::make('price_bdt')->label(__('packages.price'))->sortable(),
            IconColumn::make('published')->label(__('packages.published'))->boolean(),
        ])->defaultSort('sort_order')->recordActions([
            EditAction::make()->using(fn (MembershipPackage $record, array $data) => self::savePackage($record, $data)),
        ]);
    }

    public static function savePackage(?MembershipPackage $package, array $data): MembershipPackage
    {
        Gate::authorize($package === null ? 'create' : 'update', $package ?? MembershipPackage::class);

        return DB::transaction(function () use ($package, $data): MembershipPackage {
            $record = $package === null ? new MembershipPackage : MembershipPackage::query()->lockForUpdate()->findOrFail($package->id);
            $before = $record->exists ? $record->publicPayload() + ['published' => $record->published] : [];
            if ($record->exists) {
                unset($data['code'], $data['kind']);
            }
            $record->fill($data);
            if ($record->kind === 'membership') {
                if ($record->booking_per_month > $record->booking_total
                    || $record->booking_total > $record->duration_months * $record->booking_per_month) {
                    throw ValidationException::withMessages(['booking_total' => __('packages.invalid_quota')]);
                }
            } else {
                $record->duration_months = null;
                $record->booking_per_month = null;
                $record->booking_total = $record->kind === 'single_adda' ? 1 : null;
                $record->includes_registration = false;
            }
            $record->save();
            app(AuditLogger::class)->record('package.saved', $record, $before, $record->publicPayload() + ['published' => $record->published]);

            return $record;
        });
    }

    public static function getPages(): array
    {
        return ['index' => ListPackages::route('/')];
    }
}
