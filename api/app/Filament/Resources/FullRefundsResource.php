<?php

namespace App\Filament\Resources;

use App\Enums\StaffPermission;
use App\Filament\Resources\Pages\ListFullRefunds;
use App\Models\FullRefundRequest;
use App\Models\PaymentOrder;
use App\Services\AuditLogger;
use App\Services\Payments\PaymentOperations;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class FullRefundsResource extends Resource
{
    protected static ?string $model = FullRefundRequest::class;

    public static function getNavigationLabel(): string
    {
        return __('full.refund');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function canViewAny(): bool
    {
        return Gate::allows(StaffPermission::RefundPayments->value);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('order_id')->limit(14)->copyable(), TextColumn::make('reason')->limit(160), TextColumn::make('status')->badge(),
        ])->recordActions([
            Action::make('completed')->label(__('payments.record_refund'))->requiresConfirmation()
                ->visible(fn (FullRefundRequest $record) => $record->status === 'pending')->schema([
                    TextInput::make('reference')->label(__('payments.refund_reference'))->required()->maxLength(120),
                    Textarea::make('reason')->label(__('payments.reason'))->required()->maxLength(300),
                ])->action(function (FullRefundRequest $record, array $data): void {
                    Gate::authorize(StaffPermission::RefundPayments->value);
                    $order = PaymentOrder::query()->findOrFail($record->order_id);
                    app(PaymentOperations::class)->recordRefund(auth()->user(), $order, $data['reference'], $data['reason']);
                }),
            Action::make('decline')->label(__('groups.rejected'))->requiresConfirmation()
                ->visible(fn (FullRefundRequest $record) => $record->status === 'pending')->action(function (FullRefundRequest $record): void {
                    Gate::authorize(StaffPermission::RefundPayments->value);
                    DB::transaction(function () use ($record): void {
                        if (FullRefundRequest::query()->whereKey($record->id)->where('status', 'pending')
                            ->update(['status' => 'declined', 'updated_at' => now()])) {
                            app(AuditLogger::class)->record('full.refund_declined', $record);
                        }
                    });
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListFullRefunds::route('/')];
    }
}
