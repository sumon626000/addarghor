<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\PaymentOrder;
use App\Services\Payments\PaymentOrders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentOrderController
{
    public function store(Request $request, PaymentOrders $orders): JsonResponse
    {
        $input = $request->validate([
            'package_code' => ['required', 'string', 'max:48'],
            'idempotency_key' => ['required', 'uuid'],
            'receipt_email' => ['nullable', 'email', 'max:254'],
            'coupon' => ['nullable', 'regex:/\A[A-Z0-9_-]{2,32}\z/'],
            'gift_to' => ['nullable', 'regex:/\A[a-z0-9_]{3,20}\z/'],
        ]);
        $order = $orders->create($request->user(), $input['package_code'], $input['idempotency_key'], $input['receipt_email'] ?? null,
            array_intersect_key($input, array_flip(['coupon', 'gift_to'])));

        return $this->response($order->memberPayload());
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);
        $page = PaymentOrder::query()->where('user_id', $request->user()->id)->latest()->orderByDesc('id')->simplePaginate(20);

        return $this->response([
            'orders' => collect($page->items())->map->memberPayload()->all(),
            'page' => $page->currentPage(), 'has_more' => $page->hasMorePages(),
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return $this->response($this->owned($request, $id)->memberPayload());
    }

    public function recheck(Request $request, string $id, PaymentOrders $orders): JsonResponse
    {
        $input = $request->validate(['invoice_id' => ['nullable', 'string', 'regex:/\A[A-Za-z0-9_-]{1,120}\z/']]);
        $result = $orders->recheck($this->owned($request, $id), $input['invoice_id'] ?? null);

        return $this->response($result->memberPayload());
    }

    public function callback(Request $request, PaymentOrders $orders): JsonResponse
    {
        $input = $request->validate([
            'order_id' => ['required', 'uuid'],
            'invoice_id' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{1,120}\z/'],
        ]);
        $order = $this->owned($request, $input['order_id']);
        abort_unless($order->gateway === 'uddoktapay', 404);

        return $this->response($orders->recheck($order, $input['invoice_id'])->memberPayload());
    }

    public function webhook(Request $request, PaymentOrders $orders): JsonResponse
    {
        $input = $request->validate(['invoice_id' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{1,120}\z/']]);
        $orders->acceptWebhook('uddoktapay', $input['invoice_id'], $request->header('RT-UDDOKTAPAY-API-KEY'));

        return $this->response(['accepted' => true]);
    }

    private function owned(Request $request, string $id): PaymentOrder
    {
        return PaymentOrder::query()->where('user_id', $request->user()->id)->findOrFail($id);
    }

    private function response(array $data): JsonResponse
    {
        return ApiResponse::success($data)->header('Cache-Control', 'no-store');
    }
}
