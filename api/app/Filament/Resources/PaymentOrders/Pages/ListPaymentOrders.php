<?php

namespace App\Filament\Resources\PaymentOrders\Pages;

use App\Enums\StaffPermission;
use App\Filament\Resources\PaymentOrders\PaymentOrderResource;
use App\Services\Payments\PaymentOperations;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListPaymentOrders extends ListRecords
{
    protected static string $resource = PaymentOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPayments')->label(__('payments.export'))->requiresConfirmation()
                ->visible(fn (): bool => Gate::allows(StaffPermission::ExportData->value))
                ->action(fn (): StreamedResponse => app(PaymentOperations::class)->export(auth()->user())),
        ];
    }
}
