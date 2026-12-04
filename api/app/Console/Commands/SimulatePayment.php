<?php

namespace App\Console\Commands;

use App\Models\PaymentOrder;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentOrders;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SimulatePayment extends Command
{
    protected $signature = 'payment:simulate {order : Local payment order UUID}';

    protected $description = 'Settle a local fake payment without contacting a gateway';

    public function handle(PaymentOrders $orders): int
    {
        if (! app()->environment('local', 'testing') || config('payments.gateway') !== 'fake') {
            $this->error('The local fake gateway must be enabled.');

            return self::FAILURE;
        }

        $order = PaymentOrder::query()->where('gateway', 'fake')->findOrFail($this->argument('order'));
        Cache::put(FakePaymentGateway::key($order->id), true, now()->addHours(24));
        $this->info($orders->recheck($order)->status);

        return self::SUCCESS;
    }
}
