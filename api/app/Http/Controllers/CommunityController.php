<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\Adda;
use App\Models\CommunityContent;
use App\Services\AddaReservations;
use App\Services\FullFeatures;
use App\Services\MemberSessions;
use App\Services\Payments\MembershipEntitlements;
use App\Services\PublicConfiguration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommunityController
{
    public function addas(Request $request): JsonResponse
    {
        $this->allow($request);
        $events = $this->eventRows($request->user()->id)
            ->when($request->boolean('mine'), fn (Builder $query) => $query->whereHas('bookings',
                fn (Builder $booking) => $booking->where('user_id', $request->user()->id)),
                fn (Builder $query) => $query->where(fn (Builder $window) => $window->where('starts_at', '>=', now())
                    ->orWhereHas('bookings', fn (Builder $booking) => $booking->where('user_id', $request->user()->id)->whereNull('cancelled_at'))))
            ->orderBy('starts_at')->orderBy('id')->paginate(20);

        return ApiResponse::success(['items' => $events->items(), 'next_page' => $events->hasMorePages() ? $events->currentPage() + 1 : null]);
    }

    private function eventRows(int $member): Builder
    {
        return Adda::query()->where('status', '!=', 'draft')->withCount([
            'bookings as reserved' => fn (Builder $query) => $query->whereNull('cancelled_at'),
            'bookings as my_reservation' => fn (Builder $query) => $query->where('user_id', $member)->whereNull('cancelled_at'),
        ]);
    }

    public function showAdda(Request $request, int $id): JsonResponse
    {
        $this->allow($request);

        return ApiResponse::success($this->eventRows($request->user()->id)->findOrFail($id));
    }

    public function book(Request $request, Adda $adda, AddaReservations $reservations): JsonResponse
    {
        $fields = $request->validate(['night_meal' => ['sometimes', 'boolean']]);

        return ApiResponse::success($reservations->change($request->user(), $adda, true, $fields['night_meal'] ?? false));
    }

    public function cancel(Request $request, Adda $adda, AddaReservations $reservations): JsonResponse
    {
        return ApiResponse::success($reservations->change($request->user(), $adda, false));
    }

    public function home(Request $request): JsonResponse
    {
        $this->allow($request, full: true);
        $kinds = ['live', 'question', 'good_work'];
        if (app(FullFeatures::class)->enabled('promo_notifications')) {
            $kinds[] = 'quote';
        }
        $content = CommunityContent::query()->visibleTo($request->user()->id)
            ->whereIn('kind', $kinds)->orderByDesc('publish_at')->orderByDesc('id');
        $items = collect($kinds)
            ->flatMap(fn (string $kind) => (clone $content)->where('kind', $kind)->limit($kind === 'good_work' ? 5 : 1)->get());

        $pinned = CommunityContent::query()->visibleTo($request->user()->id)->where('kind', 'announcement')
            ->where('pinned', true)->latest('publish_at')->first();
        if ($pinned !== null) {
            $items->push($pinned);
        }
        $next = $this->eventRows($request->user()->id)->where('status', 'open')->where('starts_at', '>=', now())
            ->orderBy('starts_at')->first();

        return ApiResponse::success([
            'items' => $items->values(), 'next_adda' => $next,
            'membership' => app(MembershipEntitlements::class)->summary($request->user()),
            'sections' => app(PublicConfiguration::class)->homeSections(),
        ]);
    }

    public function announcements(Request $request): JsonResponse
    {
        $this->allow($request);
        $member = $request->user()->id;
        $items = CommunityContent::query()->visibleTo($request->user()->id)->where('kind', 'announcement')
            ->addSelect(['read_at' => DB::table('announcement_reads')->select('read_at')
                ->whereColumn('content_id', 'community_content.id')->where('user_id', $member)])
            ->orderByDesc('pinned')->orderByDesc('publish_at')->orderByDesc('id')->paginate(20);

        return ApiResponse::success(['items' => $items->items(), 'next_page' => $items->hasMorePages() ? $items->currentPage() + 1 : null]);
    }

    public function readAnnouncement(Request $request, int $id): JsonResponse
    {
        $this->allow($request);
        $member = $request->user()->id;
        abort_unless(CommunityContent::query()->visibleTo($member)->where('kind', 'announcement')->whereKey($id)->exists(), 404);
        DB::table('announcement_reads')->insertOrIgnore(['content_id' => $id, 'user_id' => $member, 'read_at' => now()]);

        return ApiResponse::success(['read' => true]);
    }

    public function showAnnouncement(Request $request, int $id): JsonResponse
    {
        $this->allow($request);

        return ApiResponse::success(CommunityContent::query()->visibleTo($request->user()->id)
            ->where('kind', 'announcement')->findOrFail($id));
    }

    private function allow(Request $request, bool $full = false): void
    {
        $account = app(MemberSessions::class)->account($request->user());
        abort_unless($account['status'] === 'active' && $account['profile_complete']
            && (! $full || ! $account['membership_required']), 403);
    }
}
