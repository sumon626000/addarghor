<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\PaymentOrder;
use App\Services\Payments\MembershipEntitlements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentReceiptController
{
    public function show(Request $request, string $id): JsonResponse
    {
        $order = PaymentOrder::query()->where('user_id', $request->user()->id)
            ->whereIn('status', ['paid', 'refunded'])->findOrFail($id);
        $payment = DB::table('payments')->where('payment_order_id', $order->id)->first();
        abort_if($payment === null, 404);

        return ApiResponse::success([
            'order_id' => $order->id, 'items' => $order->items, 'amount_minor' => $payment->amount_minor,
            'currency' => $payment->currency, 'method' => $payment->method,
            'verified_at' => Carbon::parse($payment->verified_at)->toISOString(), 'status' => $order->status,
            'company' => $payment->receipt_company === null ? null : json_decode($payment->receipt_company, true),
        ])->header('Cache-Control', 'no-store');
    }

    public function membership(Request $request, MembershipEntitlements $memberships): JsonResponse
    {
        return ApiResponse::success($memberships->summary($request->user()))->header('Cache-Control', 'no-store');
    }
}
