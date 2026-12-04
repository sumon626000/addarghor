<?php

namespace App\Services\Payments;

class PaymentGateways
{
    public function get(string $driver): PaymentGateway
    {
        if ($driver === 'fake' && app()->environment('local', 'testing')) {
            return app(FakePaymentGateway::class);
        }

        if ($driver === 'uddoktapay') {
            return new UddoktaPayGateway(config('payments.uddoktapay'));
        }

        abort(503);
    }
}
