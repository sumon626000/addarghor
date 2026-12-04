<?php

namespace App\Services\Payments;

use App\Models\PaymentOrder;
use Illuminate\Support\Facades\Cache;

class FakePaymentGateway implements PaymentGateway
{
    public function checkout(PaymentOrder $order, string $name, ?string $email): Checkout
    {
        return new Checkout(null, 'local-'.$order->id);
    }

    public function verify(string $invoice): VerifiedCharge
    {
        $order = PaymentOrder::query()->where('gateway', 'fake')->where('gateway_invoice', $invoice)->firstOrFail();
        $paid = Cache::get(self::key($order->id)) === true;

        return new VerifiedCharge($order->id, $invoice, $order->amount_minor, $paid ? 'paid' : 'pending',
            $paid ? 'local' : null, $paid ? $invoice : null);
    }

    public function acceptsWebhook(?string $key): bool
    {
        return false;
    }

    public static function key(string $id): string
    {
        return 'payment-local-settlement:'.$id;
    }
}
