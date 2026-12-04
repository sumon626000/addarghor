<?php

namespace App\Services;

use App\Enums\StaffRole;
use App\Models\FullProduct;
use App\Models\PaymentOrder;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class FullStore
{
    public function available(FullProduct $product): bool
    {
        $features = app(FullFeatures::class);

        return match ($product->type) {
            'emoji' => $features->enabled('shop_emoji'),
            'book' => $features->enabled('paid_books_store'),
            'bundle' => $features->enabled('shop_emoji') && $features->enabled('paid_books_store'),
            default => false,
        };
    }

    public function quote(User $buyer, string $code, array $options): array
    {
        app(DiscussionAccess::class)->member($buyer);
        $product = FullProduct::query()->where('code', $code)->where('published', true)->lockForUpdate()->firstOrFail();
        abort_unless($this->available($product), 404);
        $ids = $product->type === 'bundle' ? array_values(array_unique($product->components ?? [])) : [$product->id];
        $parts = FullProduct::query()->whereIn('id', $ids)->where('published', true)->get();
        abort_unless($ids && $parts->count() === count($ids)
            && $parts->every(fn (FullProduct $part) => $part->type !== 'bundle' && $this->available($part)), 404);
        $recipient = $buyer;
        if (! empty($options['gift_to'])) {
            $recipient = User::query()->where('nickname', $options['gift_to'])->where('account_status', 'active')->whereNotNull('consented_at')->first();
            abort_unless($recipient?->hasRole(StaffRole::Member) && $recipient->id !== $buyer->id
                && ! app(PrivateChatAccess::class)->minor($buyer) && ! app(PrivateChatAccess::class)->minor($recipient)
                && ! app(PrivateChatAccess::class)->blocked($buyer->id, $recipient->id), 404);
        }
        abort_if($this->owned($recipient->id)->whereIn('full_entitlements.product_id', $ids)->exists(), 409);
        $price = $product->price();
        $coupon = null;
        if (! empty($options['coupon'])) {
            $coupon = DB::table('full_coupons')->where('code', $options['coupon'])->where('active', true)
                ->where('starts_at', '<=', now())->where('ends_at', '>', now())->lockForUpdate()->first();
            abort_if($coupon === null, 422);
            $used = DB::table('full_coupon_orders')->join('payment_orders', 'payment_orders.id', '=', 'full_coupon_orders.order_id')
                ->where('coupon_id', $coupon->id)->whereIn('payment_orders.status', ['creating', 'pending', 'paid', 'refunded'])->count();
            abort_if($used >= $coupon->limit, 409);
            $price -= intdiv($price * $coupon->percentage, 100);
        }
        $price = intdiv($price, 100) * 100;
        abort_if($price < 100, 422);

        return [
            [['kind' => 'full_purchase', 'name' => $product->title, 'price_bdt' => $price / 100, 'products' => $ids,
                'recipient' => $recipient->id, 'coupon_id' => $coupon?->id]],
            $price,
        ];
    }

    public function grant(PaymentOrder $order): void
    {
        $item = $order->items[0] ?? [];
        if (($item['kind'] ?? null) !== 'full_purchase' || $order->user_id === null) {
            return;
        }
        $recipient = User::query()->whereKey($item['recipient'])->lockForUpdate()->first();
        if ($recipient === null) {
            return;
        }
        foreach ($item['products'] as $id) {
            DB::table('full_entitlements')->insertOrIgnore(['user_id' => $recipient->id, 'product_id' => $id,
                'order_id' => $order->id, 'created_at' => now()]);
        }
        if ($recipient->id !== $order->user_id) {
            app(MemberNotices::class)->record($recipient->id, 'full_gift', 'full-gift:'.$order->id);
        }
    }

    public function owned(int $member): Builder
    {
        return DB::table('full_entitlements')->join('payment_orders', 'payment_orders.id', '=', 'full_entitlements.order_id')
            ->where('full_entitlements.user_id', $member)->where('payment_orders.status', 'paid');
    }

    public function book(int $id): ?FullProduct
    {
        return app(FullFeatures::class)->enabled('paid_books_store')
            ? FullProduct::query()->where('type', 'book')->where('published', true)->where('book_id', $id)->first()
            : null;
    }

    public function validateEmoji(string $body, User $member): void
    {
        if (! str_contains($body, '[[e:')) {
            return;
        }
        preg_match_all('/\[\[e:([a-z0-9_-]{1,48})\]\]/', $body, $matches);
        $codes = array_values(array_unique($matches[1]));
        abort_unless(app(FullFeatures::class)->enabled('shop_emoji') && $codes !== []
            && substr_count($body, '[[e:') === count($matches[0])
            && $this->owned($member->id)->join('full_products', 'full_products.id', '=', 'full_entitlements.product_id')
                ->where('full_products.type', 'emoji')->whereIn('full_products.code', $codes)->distinct()->count('full_products.code') === count($codes), 422);
    }
}
