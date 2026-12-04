<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentOrder extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $hidden = ['idempotency_key', 'user_id', 'gateway_invoice'];

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'items' => 'array',
            'registers_member' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    public function memberPayload(): array
    {
        return [
            'id' => $this->id,
            'package_code' => $this->package_code,
            'status' => $this->status,
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency,
            'items' => $this->items,
            'checkout_url' => $this->status === 'pending' ? $this->checkout_url : null,
            'return_url' => $this->status === 'pending' && $this->gateway === 'uddoktapay' ? config('payments.uddoktapay.redirect_url') : null,
            'paid_at' => $this->paid_at?->toISOString(),
        ];
    }
}
