<?php

namespace App\Services\Payments;

final readonly class Checkout
{
    public function __construct(public ?string $url, public ?string $invoice = null) {}
}
