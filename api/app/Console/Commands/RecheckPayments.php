<?php

namespace App\Console\Commands;

use App\Models\PaymentOrder;
use App\Services\Payments\PaymentOrders;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RecheckPayments extends Command
{
    protected $signature = 'payment:recheck';

    protected $description = 'Recheck pending payment orders with a known gateway invoice';

    public function handle(PaymentOrders $payments): int
    {
        $orders = PaymentOrder::query()->whereIn('status', ['creating', 'pending'])
            ->whereNotNull('gateway_invoice')->where(function ($query) {
                $query->whereNull('last_recheck_at')->orWhere('last_recheck_at', '<=', now()->subMinutes(5));
            })->orderByRaw('COALESCE(last_recheck_at, created_at)')->limit(12)->get();

        foreach ($orders as $order) {
            $order->forceFill(['last_recheck_at' => now()])->save();
            try {
                $payments->recheck($order);
            } catch (HttpExceptionInterface $error) {
                Log::notice('payment.recheck_deferred', ['order_id' => $order->id, 'status' => $error->getStatusCode()]);
            }
        }

        return self::SUCCESS;
    }
}
