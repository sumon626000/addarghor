<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\FullProduct;
use App\Models\PaymentOrder;
use App\Services\DiscussionAccess;
use App\Services\FullFeatures;
use App\Services\FullStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FullStoreController
{
    public function index(Request $request, string $type, FullStore $store, FullFeatures $features): JsonResponse
    {
        $this->authorizeType($request, $type, $features);
        $filters = $request->validate(['section' => ['sometimes', 'in:'.implode(',', FullProduct::BOXES)], 'owned' => ['sometimes', 'boolean'],
            'wishlist' => ['sometimes', 'boolean']]);
        $owner = $request->user()->id;
        $ids = $store->owned($owner)->select('full_entitlements.product_id');
        $base = FullProduct::query()->where('type', $type)->where('published', true)->orderBy('id');
        if (isset($filters['section'])) {
            $base->where('section', $filters['section']);
        }
        if ($filters['owned'] ?? false) {
            $base->whereIn('id', clone $ids);
        }
        if ($filters['wishlist'] ?? false) {
            $base->whereIn('id', DB::table('full_wishlist')->where('user_id', $owner)->select('product_id'));
        }
        $page = $base->paginate(25);
        $products = collect($page->items());
        $owned = $ids->whereIn('full_entitlements.product_id', $products->pluck('id'))->pluck('full_entitlements.product_id')->all();
        $wish = DB::table('full_wishlist')->where('user_id', $owner)->whereIn('product_id', $products->pluck('id'))->pluck('product_id')->all();

        return ApiResponse::success(['items' => $products->map(fn (FullProduct $product) => $product->publicProduct() + [
            'owned' => in_array($product->id, $owned, true), 'wished' => in_array($product->id, $wish, true),
        ]),
            'boxes' => $type === 'emoji' ? FullProduct::BOXES : [], 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
            headers: ['Cache-Control' => 'no-store']);
    }

    public function art(Request $request, string $code, FullFeatures $features): JsonResponse
    {
        $features->authorize($request->user(), 'shop_emoji');
        $path = FullProduct::query()->where('type', 'emoji')->where('code', $code)->where('published', true)->value('art_path');
        $disk = Storage::disk('local');
        abort_unless(is_string($path) && str_starts_with($path, 'full/emoji/') && $disk->exists($path) && $disk->size($path) <= 350000, 404);

        return ApiResponse::success(['image' => base64_encode($disk->get($path))], headers: ['Cache-Control' => 'private, no-store']);
    }

    public function reviews(Request $request, int $id, FullFeatures $features): JsonResponse
    {
        $features->authorize($request->user(), 'paid_books_store');
        $this->book($id);
        $rows = DB::table('full_reviews')->where('product_id', $id)->whereNotNull('approved_at')
            ->orderByDesc('approved_at')->orderByDesc('id')->paginate(20, ['rating', 'body', 'approved_at']);

        return ApiResponse::success(['items' => $rows->items(), 'next_page' => $rows->hasMorePages() ? $rows->currentPage() + 1 : null]);
    }

    public function review(Request $request, int $id, FullStore $store, FullFeatures $features): JsonResponse
    {
        $features->authorize($request->user(), 'paid_books_store');
        $this->book($id);
        $owner = $request->user()->id;
        abort_unless($store->owned($owner)->where('full_entitlements.product_id', $id)->exists(), 403);
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'body' => ['required', 'string', 'max:1000']]);
        DB::table('full_reviews')->upsert([$data + ['user_id' => $owner, 'product_id' => $id, 'approved_at' => null,
            'created_at' => now(), 'updated_at' => now()]], ['user_id', 'product_id'], ['rating', 'body', 'approved_at', 'updated_at']);

        return ApiResponse::success(['saved' => true]);
    }

    public function wishlist(Request $request, int $id, FullFeatures $features): JsonResponse
    {
        $features->authorize($request->user(), 'paid_books_store');
        $value = $request->validate(['wished' => ['required', 'boolean']])['wished'];
        $key = ['user_id' => $request->user()->id, 'product_id' => $id];
        if ($value) {
            $this->book($id);
            DB::table('full_wishlist')->insertOrIgnore($key);
        } else {
            DB::table('full_wishlist')->where($key)->delete();
        }

        return ApiResponse::success(['wished' => (bool) $value]);
    }

    public function refund(Request $request, string $id, FullFeatures $features): JsonResponse
    {
        app(DiscussionAccess::class)->member($request->user());
        abort_unless($features->enabled('shop_emoji') || $features->enabled('paid_books_store'), 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $order = PaymentOrder::query()->where('user_id', $request->user()->id)->where('status', 'paid')->findOrFail($id);
        abort_unless(($order->items[0]['kind'] ?? null) === 'full_purchase', 404);
        DB::table('full_refund_requests')->insertOrIgnore(['order_id' => $order->id, 'reason' => $data['reason'],
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        return ApiResponse::success(['status' => DB::table('full_refund_requests')->where('order_id', $id)->value('status')]);
    }

    public function refunds(Request $request, FullFeatures $features): JsonResponse
    {
        app(DiscussionAccess::class)->member($request->user());
        abort_unless($features->enabled('shop_emoji') || $features->enabled('paid_books_store'), 404);
        $rows = DB::table('full_refund_requests as refund')->join('payment_orders as orders', 'orders.id', '=', 'refund.order_id')
            ->where('orders.user_id', $request->user()->id)->orderByDesc('refund.id')->limit(50)->get(['refund.order_id', 'refund.status', 'refund.created_at']);

        return ApiResponse::success(['items' => $rows]);
    }

    private function authorizeType(Request $request, string $type, FullFeatures $features): void
    {
        if ($type === 'bundle') {
            app(DiscussionAccess::class)->member($request->user());
            abort_unless($features->enabled('shop_emoji') && $features->enabled('paid_books_store'), 404);
        } else {
            $features->authorize($request->user(), $type === 'emoji' ? 'shop_emoji' : 'paid_books_store');
        }
    }

    private function book(int $id): void
    {
        abort_unless(FullProduct::query()->where('type', 'book')->where('published', true)->whereKey($id)->exists(), 404);
    }
}
