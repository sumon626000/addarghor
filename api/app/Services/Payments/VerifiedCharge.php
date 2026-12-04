<?php

namespace App\Services\Payments;

final readonly class VerifiedCharge
{
    public function __construct(
        public string $order,
        public string $invoice,
        public int $amountMinor,
        public string $status,
        public ?string $method = null,
        public ?string $transaction = null,
    ) {}
}
