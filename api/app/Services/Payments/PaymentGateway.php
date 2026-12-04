<?php

namespace App\Services\Payments;

use App\Models\PaymentOrder;

interface PaymentGateway
{
    public function checkout(PaymentOrder $order, string $name, ?string $email): Checkout;

    public function verify(string $invoice): VerifiedCharge;

    public function acceptsWebhook(?string $key): bool;
}
