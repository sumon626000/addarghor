<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListFullCoupons;
use App\Models\FullCoupon;
use App\Services\AuditLogger;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class FullCouponsResource extends Resource
{
    protected static ?string $model = FullCoupon::class;

    public static function getNavigationLabel(): string
    {
        return __('full.coupon');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(StaffPermission::ManageSettings->value);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable(), TextColumn::make('percentage'), TextColumn::make('ends_at')->dateTime(),
        ])->recordActions([EditAction::make()->schema(self::fields())->using(fn (FullCoupon $record, array $data) => self::save($data, $record))]);
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->schema(self::fields())->using(fn (array $data) => self::save($data));
    }

    private static function fields(): array
    {
        return [
            TextInput::make('code')->label(__('part14.code'))->required()->regex('/\A[A-Z0-9_-]{2,32}\z/')->unique(ignoreRecord: true),
            TextInput::make('percentage')->label(__('full.percent'))->integer()->minValue(1)->maxValue(90)->required(),
            TextInput::make('limit')->label(__('full.limit'))->integer()->minValue(1)->maxValue(100000)->required(),
            DateTimePicker::make('starts_at')->label(__('community.starts_at'))->required()->timezone('Asia/Dhaka'),
            DateTimePicker::make('ends_at')->label(__('ops.ends_at'))->required()->after('starts_at')->timezone('Asia/Dhaka'),
            Toggle::make('active')->label(__('library.active')),
        ];
    }

    private static function save(array $data, ?FullCoupon $record = null): FullCoupon
    {
        Gate::authorize(StaffPermission::ManageSettings->value);

        return DB::transaction(function () use ($data, $record): FullCoupon {
            $coupon = $record === null ? new FullCoupon : FullCoupon::query()->lockForUpdate()->findOrFail($record->id);
            $coupon->fill($data)->save();
            app(AuditLogger::class)->record('full.coupon_saved', $coupon);

            return $coupon;
        });
    }

    public static function getPages(): array
    {
        return ['index' => ListFullCoupons::route('/')];
    }
}
