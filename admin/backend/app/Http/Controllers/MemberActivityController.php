<?php

namespace App\Http\Controllers;

use App\Membership\MembershipSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MemberActivityController
{
    public function show(Request $request)
    {
        $locale = $request->validate(['locale' => 'sometimes|in:bn,en'])['locale'] ?? 'bn';
        $uid = (int) $request->attributes->get('adda_user_id');
        $now = time();
        $events = DB::table('adda_events')->where('state', 'published')->where('starts_at', '>', $now)
            ->orderBy('starts_at')->orderBy('id')->limit(5)->get(['id', "title_$locale as title", 'starts_at']);
        $tickets = DB::table('adda_bookings as b')->join('adda_events as e', 'e.id', '=', 'b.event_id')
            ->where('b.user_id', $uid)
            ->where(fn ($q) => $q->where('e.starts_at', '>=', $now)->orWhere('b.created_at', '>=', $now - 7 * 86400))
            ->orderByDesc('b.created_at')->orderByDesc('b.id')->limit(6)
            ->get(['b.id', 'e.id as event_id', "e.title_$locale as title", 'e.starts_at', 'e.state as event_state', 'b.state']);
        $memberships = MembershipSummary::forMember($uid, $now);
        $membership = $memberships->firstWhere('status', 'active') ?? $memberships->firstWhere('status', 'upcoming') ?? $memberships->first();
        $reading = config('adda.library_enabled') ? $this->reading($uid, $locale, $now) : [];
        $orders = DB::table('adda_membership_orders')->where('user_id', $uid)->orderByDesc('created_at')
            ->orderByDesc('id')->limit(5)->get(['id', 'amount_minor', 'currency', 'state', 'created_at']);
        $bookOrders = DB::table('library_orders as o')->join('library_books as b', 'b.id', '=', 'o.book_id')
            ->where('o.user_id', $uid)->orderByDesc('o.created_at')->orderByDesc('o.id')->limit(5)
            ->get(['o.id', 'o.amount_minor', 'o.currency', 'o.state', 'o.created_at', 'b.title', 'b.title_bn']);
        return response()->json([
            'events' => $events,
            'tickets' => $tickets,
            'membership' => $membership,
            'reading' => $reading,
            'orders' => $orders,
            'book_orders' => $bookOrders,
            'server_time' => $now,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function reading(int $uid, string $locale, int $now)
    {
        return DB::table('library_progress as p')->join('library_books as b', 'b.id', '=', 'p.book_id')
            ->where('p.user_id', $uid)->where('b.published', true)->where('b.license_until', '>', $now)
            ->where(function ($books) use ($uid) {
                $books->where('b.price_minor', 0);
                if (config('adda.paid_books_approved')) {
                    $books->orWhereExists(fn ($q) => $q->selectRaw('1')->from('library_purchases as purchases')
                        ->whereColumn('purchases.book_id', 'b.id')->where('purchases.user_id', $uid));
                }
            })
            ->orderByDesc('p.updated_at')->orderBy('b.title')->orderBy('b.id')->limit(5)
            ->get(['b.id', 'b.title', 'b.title_bn', 'b.format', 'b.page_count', 'p.position'])
            ->map(function ($row) use ($locale) {
                if ($locale === 'bn' && $row->title_bn) $row->title = $row->title_bn;
                unset($row->title_bn);
                return $row;
            });
    }
}
