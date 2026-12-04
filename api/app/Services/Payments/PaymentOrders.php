<?php

namespace App\Services\Payments;

use App\Enums\StaffRole;
use App\Models\MembershipPackage;
use App\Models\PaymentOrder;
use App\Models\User;
use App\Services\FullStore;
use App\Services\MemberNotices;
use App\Services\MemberSessions;
use App\Services\PublicConfiguration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentOrders
{
    public function __construct(private readonly PaymentGateways $gateways) {}

    public function create(User $member, string $code, string $key, ?string $email, array $options = []): PaymentOrder
    {
        $driver = (string) config('payments.gateway');
        [$order, $buyer] = DB::transaction(function () use ($member, $code, $key, $driver, $email, $options): array {
            $user = User::query()->lockForUpdate()->findOrFail($member->id);
            $account = app(MemberSessions::class)->account($user);
            abort_unless($user->hasRole(StaffRole::Member) && $account['status'] === 'active' && $account['profile_complete'], 403);

            $orders = PaymentOrder::query()->where('user_id', $user->id);
            $existing = (clone $orders)->where('idempotency_key', $key)->first();
            if ($existing !== null) {
                abort_unless($existing->package_code === $code, 409);

                return [$existing, null];
            }
            abort_if((clone $orders)->whereIn('status', ['creating', 'pending'])->exists(), 409);
            $gateway = $this->gateways->get($driver);
            if ($gateway instanceof UddoktaPayGateway) {
                $gateway->ensureCheckoutReady();
            }
            $receiptEmail = $email ?? $user->email;
            abort_if($driver === 'uddoktapay' && ! filter_var($receiptEmail, FILTER_VALIDATE_EMAIL), 422);

            $registers = false;
            if (str_starts_with($code, 'full-')) {
                [$items, $amountMinor] = app(FullStore::class)->quote($user, $code, $options);
            } else {
                abort_if(! empty($options['coupon']) || ! empty($options['gift_to']), 422);
                $package = MembershipPackage::publishedCatalog()->where('code', $code)
                    ->whereIn('kind', ['single_adda', 'membership'])->lockForUpdate()->firstOrFail();
                $items = [$package->publicPayload()];
                $registered = (clone $orders)->where('status', 'paid')->where('registers_member', true)->exists();
                if ($package->kind === 'single_adda' && ! $registered) {
                    $registration = MembershipPackage::publishedCatalog()->where('code', 'registration')
                        ->where('kind', 'registration')->lockForUpdate()->firstOrFail();
                    $items[] = $registration->publicPayload();
                }
                $registers = $package->includes_registration || count($items) > 1;
                $amountMinor = array_sum(array_column($items, 'price_bdt')) * 100;
            }
            abort_unless($amountMinor > 0, 422);

            $order = new PaymentOrder;
            $order->forceFill([
                'id' => (string) Str::uuid(), 'user_id' => $user->id, 'idempotency_key' => $key,
                'package_code' => $package->code, 'amount_minor' => $amountMinor, 'currency' => 'BDT',
                'items' => $items, 'registers_member' => $registers,
                'gateway' => $driver, 'status' => 'creating',
            ])->save();
            if (isset($items[0]['coupon_id'])) {
                DB::table('full_coupon_orders')->insert(['coupon_id' => $items[0]['coupon_id'], 'order_id' => $order->id]);
            }

            return [$order, ['name' => $user->name, 'email' => $receiptEmail]];
        });

        if ($buyer === null) {
            return $order;
        }

        // A lost provider response leaves the reserved order available for reconciliation.
        $checkout = $this->gateways->get($order->gateway)->checkout($order, $buyer['name'], $buyer['email']);

        return DB::transaction(function () use ($order, $checkout): PaymentOrder {
            $current = PaymentOrder::query()->lockForUpdate()->findOrFail($order->id);
            if (in_array($current->status, ['creating', 'pending'], true)) {
                $current->forceFill([
                    'status' => 'pending',
                    'checkout_url' => $checkout->url,
                    'gateway_invoice' => $current->gateway_invoice ?? $checkout->invoice,
                ])->save();
                if ($current->user_id !== null) {
                    app(MemberNotices::class)->record($current->user_id, 'payment_pending', 'payment-pending:'.$current->id);
                }
            }

            return $current;
        });
    }

    public function recheck(PaymentOrder $order, ?string $invoice = null): PaymentOrder
    {
        if (in_array($order->status, ['paid', 'refunded'], true)) {
            abort_if($invoice !== null && $invoice !== $order->gateway_invoice, 409);

            return $order;
        }

        $invoice ??= $order->gateway_invoice;
        abort_if($invoice === null, 409);
        abort_if($order->gateway_invoice !== null && $order->gateway_invoice !== $invoice, 409);

        $charge = $this->gateways->get($order->gateway)->verify($invoice);
        abort_unless($charge->order === $order->id && $charge->invoice === $invoice, 409);

        return $this->apply($order->gateway, $charge);
    }

    public function acceptWebhook(string $driver, string $invoice, ?string $key): PaymentOrder
    {
        $gateway = $this->gateways->get($driver);
        abort_unless($gateway->acceptsWebhook($key), 401);

        $settled = PaymentOrder::query()->where('gateway', $driver)->where('gateway_invoice', $invoice)
            ->whereIn('status', ['paid', 'refunded'])->first();
        if ($settled !== null) {
            return $settled;
        }

        return $this->apply($driver, $gateway->verify($invoice));
    }

    private function apply(string $driver, VerifiedCharge $charge): PaymentOrder
    {
        abort_unless(Str::isUuid($charge->order), 409);

        try {
            return DB::transaction(function () use ($driver, $charge): PaymentOrder {
                $order = PaymentOrder::query()->lockForUpdate()->findOrFail($charge->order);
                abort_unless($order->gateway === $driver && $order->currency === 'BDT'
                    && $order->amount_minor === $charge->amountMinor
                    && ($order->gateway_invoice === null || $order->gateway_invoice === $charge->invoice), 409);

                if (in_array($order->status, ['paid', 'refunded'], true)) {
                    return $order;
                }
                if ($order->status === 'failed' && $charge->status === 'pending') {
                    return $order;
                }
                if ($charge->status === 'paid') {
                    abort_unless(is_string($charge->method) && $charge->method !== '' && strlen($charge->method) <= 40
                        && is_string($charge->transaction) && $charge->transaction !== '' && strlen($charge->transaction) <= 120, 409);

                    DB::table('payments')->insert([
                        'payment_order_id' => $order->id, 'amount_minor' => $charge->amountMinor,
                        'currency' => $order->currency, 'gateway' => $driver, 'invoice_id' => $charge->invoice,
                        'method' => $charge->method, 'transaction_id' => $charge->transaction, 'verified_at' => now(),
                        'receipt_company' => json_encode(app(PublicConfiguration::class)->snapshot()['company'], JSON_THROW_ON_ERROR),
                    ]);
                }

                $order->forceFill([
                    'gateway_invoice' => $charge->invoice, 'status' => $charge->status,
                    'paid_at' => $charge->status === 'paid' ? now() : null,
                ])->save();

                if ($charge->status === 'paid') {
                    app(MembershipEntitlements::class)->grant($order);
                    app(FullStore::class)->grant($order);
                }
                if ($order->user_id !== null && in_array($charge->status, ['paid', 'failed', 'pending'], true)) {
                    app(MemberNotices::class)->record($order->user_id, 'payment_'.$charge->status,
                        'payment-'.$charge->status.':'.$order->id);
                }

                return $order;
            });
        } catch (UniqueConstraintViolationException) {
            abort(409);
        }
    }
}
