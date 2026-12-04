<?php

namespace App\Services\Payments;

use App\Enums\StaffPermission;
use App\Mail\MemberPaymentNotice;
use App\Models\PaymentOrder;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\MemberNotices;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentOperations
{
    public function resendReceipt(User $actor, PaymentOrder $order): void
    {
        Gate::forUser($actor)->authorize('reconcile', $order);
        $member = User::query()->find($order->user_id);
        if (! in_array($order->status, ['paid', 'refunded'], true) ||
            ! $member?->email_verified_at || ! filter_var($member->email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['receipt' => __('payments.receipt_unavailable')]);
        }

        $locale = $member->language === 'bn' ? 'bn' : 'en';
        Mail::to($member->email)->locale($locale)->queue(new MemberPaymentNotice(
            __('payments.receipt_subject', locale: $locale),
            [
                __('payments.order', locale: $locale).' '.$order->id,
                __('payments.amount', locale: $locale).' '.$order->currency.' '.number_format($order->amount_minor / 100, 2),
                __('payments.receipt_app', locale: $locale),
            ],
        ));
        app(AuditLogger::class)->record('payment.receipt_queued', $order, actor: $actor);
    }

    public function reconcile(User $actor, PaymentOrder $order, ?string $invoice): PaymentOrder
    {
        Gate::forUser($actor)->authorize('reconcile', $order);
        $validated = Validator::make(['invoice' => $invoice], [
            'invoice' => ['nullable', 'string', 'regex:/\A[A-Za-z0-9_-]{1,120}\z/'],
        ])->validate();
        $updated = app(PaymentOrders::class)->recheck($order, $validated['invoice'] ?? null);
        app(AuditLogger::class)->record('payment.rechecked', $updated,
            before: ['status' => $order->status], after: ['status' => $updated->status], actor: $actor);

        return $updated;
    }

    public function export(User $actor): StreamedResponse
    {
        Gate::forUser($actor)->authorize(StaffPermission::ExportData->value);
        Gate::forUser($actor)->authorize('viewAny', PaymentOrder::class);
        app(AuditLogger::class)->record('payment.csv_exported', actor: $actor);

        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, ['order', 'package', 'state', 'amount_poisha', 'currency', 'method', 'verified_at'], escape: '');
            $rows = PaymentOrder::query()->leftJoin('payments', 'payments.payment_order_id', '=', 'payment_orders.id')
                ->select(['payment_orders.id', 'package_code', 'status', 'payment_orders.amount_minor',
                    'payment_orders.currency', 'payments.method', 'payments.verified_at'])->lazyById(250, 'payment_orders.id', 'id');
            foreach ($rows as $row) {
                $fields = [$row->id, $row->package_code, $row->status, $row->amount_minor, $row->currency, $row->method, $row->verified_at];
                fputcsv($stream, array_map(static function (mixed $value): string {
                    $text = (string) $value;

                    return preg_match('/\A[\s\x{FEFF}]*[=+@-]|\A[\t\r\n]/u', $text) ? "'".$text : $text;
                }, $fields), escape: '');
            }
            fclose($stream);
        }, 'payments.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function recordRefund(User $actor, PaymentOrder $order, string $reference, string $reason): void
    {
        Gate::forUser($actor)->authorize('recordRefund', $order);
        $fields = Validator::make(compact('reference', 'reason'), [
            'reference' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:300'],
        ])->validate();

        try {
            DB::transaction(function () use ($actor, $order, $fields): void {
                $current = PaymentOrder::query()->lockForUpdate()->findOrFail($order->id);
                if ($current->status !== 'paid') {
                    throw ValidationException::withMessages(['reference' => __('payments.refund_invalid')]);
                }
                DB::table('payment_refunds')->insert([
                    'payment_order_id' => $current->id, 'staff_user_id' => $actor->id, 'gateway' => $current->gateway,
                    'reference' => $fields['reference'], 'reason' => $fields['reason'],
                    'amount_minor' => $current->amount_minor, 'recorded_at' => now(),
                ]);
                DB::table('membership_entitlements')->where('payment_order_id', $current->id)->update(['revoked_at' => now()]);
                $current->forceFill(['status' => 'refunded'])->save();
                if (($current->items[0]['kind'] ?? null) === 'full_purchase') {
                    DB::table('full_refund_requests')->where('order_id', $current->id)->update(['status' => 'refunded', 'updated_at' => now()]);
                }
                if ($current->user_id !== null) {
                    app(MemberNotices::class)->record($current->user_id, 'payment_refunded', 'payment-refund:'.$current->id);
                }
                app(AuditLogger::class)->record('payment.refund_recorded', $current, ['status' => 'paid'],
                    ['status' => 'refunded', 'amount_minor' => $current->amount_minor, 'reason' => $fields['reason']], $actor);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['reference' => __('payments.refund_invalid')]);
        }
    }
}
