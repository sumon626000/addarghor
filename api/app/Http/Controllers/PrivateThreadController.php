<?php

namespace App\Http\Controllers;

use App\Enums\StaffRole;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\PrivateChatAccess;
use App\Services\PublicConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrivateThreadController
{
    public function index(Request $request, PrivateChatAccess $access): JsonResponse
    {
        $access->validateMember($request->user());
        $member = $request->user()->id;
        $page = $access->participants($member)->whereIn('status', ['pending', 'accepted'])
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('member_blocks as block')
                ->whereRaw('(block.user_id = ? and block.blocked_user_id = case when first_user_id = ? then second_user_id else first_user_id end) or (block.blocked_user_id = ? and block.user_id = case when first_user_id = ? then second_user_id else first_user_id end)',
                    [$member, $member, $member, $member]))
            ->join('users as peer', fn ($join) => $join->whereRaw('peer.id = case when private_threads.first_user_id = ? then private_threads.second_user_id else private_threads.first_user_id end', [$member]))
            ->where('peer.account_status', 'active')->orderByDesc('private_threads.updated_at')
            ->orderByDesc('private_threads.id')->paginate(25, ['private_threads.id', 'status', 'requested_by',
                'peer.id as peer_id', 'peer.nickname']);
        $rows = collect($page->items())->map(fn ($thread) => [
            'id' => $thread->id, 'peer_id' => $thread->peer_id, 'nickname' => $thread->nickname,
            'status' => $thread->status, 'incoming' => $thread->requested_by !== $member,
        ]);

        return ApiResponse::success(['items' => $rows, 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
            headers: ['Cache-Control' => 'no-store']);
    }

    public function people(Request $request, PrivateChatAccess $access): JsonResponse
    {
        $member = $request->user();
        $access->validateMember($member);
        $term = $request->validate(['q' => ['required', 'regex:/\A[a-z0-9_]{3,20}\z/']])['q'];
        // Exact lookup avoids wildcard nickname enumeration and keeps phone data private.
        $peer = User::query()->where('nickname', $term)->where('account_status', 'active')->whereNotNull('consented_at')->first();
        $items = [];
        if ($peer !== null && $peer->id !== $member->id && $peer->hasRole(StaffRole::Member) && ! $access->blocked($member->id, $peer->id)) {
            $connected = $access->participants($member->id)->where('status', 'accepted')
                ->where(fn ($query) => $query->where('first_user_id', $peer->id)->orWhere('second_user_id', $peer->id))->exists();
            if ((! $access->minor($member) && ! $access->minor($peer)) || $connected) {
                $items[] = ['id' => $peer->id, 'nickname' => $peer->nickname, 'bio' => $peer->bio,
                    'can_request' => $peer->chat_request_policy === 'members' && ! $connected];
            }
        }

        return ApiResponse::success(['items' => $items], headers: ['Cache-Control' => 'no-store']);
    }

    public function create(Request $request, PrivateChatAccess $access): JsonResponse
    {
        $member = $request->user();
        $access->validateMember($member);
        $target = (int) $request->validate(['member_id' => ['required', 'integer', 'min:1']])['member_id'];
        abort_if($target === $member->id, 422);
        [$first, $second] = $member->id < $target ? [$member->id, $target] : [$target, $member->id];

        return DB::transaction(function () use ($first, $second, $target, $member, $access): JsonResponse {
            $pair = User::query()->whereIn('id', [$first, $second])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $peer = $pair[$target] ?? null;
            abort_unless($peer?->hasRole(StaffRole::Member), 404);
            $access->validateMember($peer);
            abort_if($access->blocked($member->id, $target), 404);
            $existing = DB::table('private_threads')->where('first_user_id', $first)->where('second_user_id', $second)->first();
            if ($existing !== null && in_array($existing->status, ['pending', 'accepted'], true)) {
                return ApiResponse::success(['id' => $existing->id, 'status' => $existing->status]);
            }
            abort_if($access->minor($pair[$member->id]) || $access->minor($peer) || $peer->chat_request_policy !== 'members', 403);
            // A declined request stays closed unless the recipient initiates a new request.
            abort_if($existing !== null && $existing->requested_by === $member->id, 409);
            $limit = max(1, min(40, (int) (app(PublicConfiguration::class)->formData()['chat_rules']['request_limit'] ?? 10)));
            abort_if(DB::table('private_threads')->where('requested_by', $member->id)->where('created_at', '>=', now()->subDay())->count() >= $limit, 429);
            $values = ['requested_by' => $member->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()];
            if ($existing !== null) {
                DB::table('private_threads')->where('id', $existing->id)->update($values);
                $id = $existing->id;
            } else {
                $id = DB::table('private_threads')->insertGetId($values + ['first_user_id' => $first, 'second_user_id' => $second]);
            }

            return ApiResponse::success(['id' => $id, 'status' => 'pending'], 201);
        }, 3);
    }

    public function decide(Request $request, int $id, PrivateChatAccess $access): JsonResponse
    {
        $status = $request->validate(['status' => ['required', 'in:accepted,declined']])['status'];
        DB::transaction(function () use ($request, $id, $access, $status): void {
            $thread = $access->thread($request->user(), $id, true);
            abort_if($thread->requested_by === $request->user()->id, 403);
            if ($thread->status === $status) {
                return;
            }
            abort_unless($thread->status === 'pending', 409);
            DB::table('private_threads')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
        }, 3);

        return ApiResponse::success(['status' => $status]);
    }

    public function block(Request $request, int $id, PrivateChatAccess $access): JsonResponse
    {
        $member = $request->user();
        $access->validateMember($member);
        abort_if($member->id === $id, 422);
        DB::transaction(function () use ($member, $id, $access): void {
            $pair = User::query()->whereIn('id', [$member->id, $id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            abort_unless(($pair[$id] ?? null)?->hasRole(StaffRole::Member), 404);
            $thread = $access->participants($member->id)->where(fn ($query) => $query->where('first_user_id', $id)
                ->orWhere('second_user_id', $id))->lockForUpdate()->first();
            if ($thread?->status === 'pending') {
                DB::table('private_threads')->where('id', $thread->id)->update(['status' => 'declined', 'updated_at' => now()]);
            }
            DB::table('member_blocks')->insertOrIgnore(['user_id' => $member->id, 'blocked_user_id' => $id, 'created_at' => now()]);
        }, 3);

        return ApiResponse::success(['blocked' => true]);
    }

    public function blockByNickname(Request $request, PrivateChatAccess $access): JsonResponse
    {
        $access->validateMember($request->user());
        $name = $request->validate(['nickname' => ['required', 'regex:/\A[a-z0-9_]{3,20}\z/']])['nickname'];
        $id = User::query()->where('nickname', $name)->value('id');
        abort_if($id === null, 404);

        return $this->block($request, (int) $id, $access);
    }
}
