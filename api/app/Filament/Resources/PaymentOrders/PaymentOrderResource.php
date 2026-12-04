<?php

namespace App\Filament\Resources\PaymentOrders;

use App\Filament\Resources\PaymentOrders\Pages\ListPaymentOrders;
use App\Models\PaymentOrder;
use App\Services\Payments\PaymentOperations;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PaymentOrderResource extends Resource
{
    protected static ?string $model = PaymentOrder::class;

    protected static ?string $slug = 'payments';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 50;

    public static function getNavigationLabel(): string
    {
        return __('payments.title');
    }

    public static function getPluralModelLabel(): string
    {
        return __('payments.title');
    }

    public static function table(Table $table): Table
    {
        $statuses = collect(['creating', 'pending', 'paid', 'failed', 'refunded'])
            ->mapWithKeys(fn (string $status): array => [$status => __('payments.'.$status)])->all();

        return $table->columns([
            TextColumn::make('id')->label(__('payments.order'))->searchable()->copyable()->limit(12),
            TextColumn::make('user_id')->label(__('payments.member')),
            TextColumn::make('package_code')->label(__('payments.package'))->searchable(),
            TextColumn::make('amount_minor')->label(__('payments.amount'))->money('BDT', divideBy: 100)->sortable(),
            TextColumn::make('status')->label(__('payments.status'))->badge()
                ->formatStateUsing(fn (string $state): string => __('payments.'.$state)),
            TextColumn::make('gateway_invoice')->label(__('payments.invoice'))->searchable(),
            TextColumn::make('last_recheck_at')->label(__('payments.last_check'))->dateTime(),
        ])->filters([
            SelectFilter::make('status')->label(__('payments.status'))->options($statuses),
        ])->defaultSort('created_at', 'desc')->recordActions([
            Action::make('reconcile')->label(__('payments.verify'))
                ->visible(fn (PaymentOrder $record): bool => ! in_array($record->status, ['paid', 'refunded'], true) && Gate::allows('reconcile', $record))
                ->schema([TextInput::make('invoice')->label(__('payments.invoice'))->maxLength(120)])
                ->action(function (Action $action, PaymentOrder $record, array $data): void {
                    try {
                        $updated = app(PaymentOperations::class)->reconcile(auth()->user(), $record, $data['invoice'] ?? null);
                        Notification::make()->success()->title(__('payments.'.$updated->status))->send();
                    } catch (HttpExceptionInterface) {
                        Notification::make()->danger()->title(__('payments.verify_failed'))->send();
                        $action->halt();
                    }
                }),
            Action::make('resendReceipt')->label(__('payments.resend_receipt'))->requiresConfirmation()
                ->visible(fn (PaymentOrder $record): bool => in_array($record->status, ['paid', 'refunded'], true) && Gate::allows('reconcile', $record))
                ->action(function (PaymentOrder $record): void {
                    app(PaymentOperations::class)->resendReceipt(auth()->user(), $record);
                    Notification::make()->success()->title(__('payments.receipt_queued'))->send();
                }),
            Action::make('recordRefund')->label(__('payments.record_refund'))->color('danger')->requiresConfirmation()
                ->modalDescription(__('payments.refund_explanation'))
                ->visible(fn (PaymentOrder $record): bool => $record->status === 'paid' && Gate::allows('recordRefund', $record))
                ->schema([
                    TextInput::make('reference')->label(__('payments.refund_reference'))->required()->maxLength(120),
                    Textarea::make('reason')->label(__('payments.reason'))->required()->maxLength(300),
                ])->action(function (PaymentOrder $record, array $data): void {
                    app(PaymentOperations::class)->recordRefund(auth()->user(), $record, $data['reference'], $data['reason']);
                    Notification::make()->success()->title(__('payments.refunded'))->send();
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPaymentOrders::route('/')];
    }
}
