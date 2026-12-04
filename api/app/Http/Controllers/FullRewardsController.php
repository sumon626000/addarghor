<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\DiscussionGroup;
use App\Models\User;
use App\Services\DiscussionAccess;
use App\Services\FullFeatures;
use App\Services\FullReactions;
use App\Services\MemberNotices;
use App\Services\PrivateChatAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FullRewardsController
{
    public function index(Request $request, FullFeatures $features): JsonResponse
    {
        $features->authorize($request->user(), 'gamification');
        $user = $request->user()->id;
        $days = DB::table('full_rewards')->where('user_id', $user)->count();
        $referrals = DB::table('full_referrals')->where('referrer_id', $user)->count();

        return ApiResponse::success(['days' => $days, 'referrals' => $referrals, 'badges' => array_values(array_filter([
            $days >= 7 ? 'seven_days' : null, $days >= 30 ? 'thirty_days' : null, $referrals > 0 ? 'invited' : null,
        ])), 'claimed' => DB::table('full_rewards')->where('user_id', $user)->where('day', now('Asia/Dhaka')->toDateString())->exists()]);
    }

    public function claim(Request $request, FullFeatures $features): JsonResponse
    {
        $features->authorize($request->user(), 'gamification');
        DB::table('full_rewards')->insertOrIgnore(['user_id' => $request->user()->id,
            'day' => now('Asia/Dhaka')->toDateString(), 'created_at' => now()]);

        return $this->index($request, $features);
    }

    public function referral(Request $request, FullFeatures $features): JsonResponse
    {
        $user = $request->user();
        $features->authorize($user, 'gamification');
        $name = $request->validate(['nickname' => ['required', 'regex:/\A[a-z0-9_]{3,20}\z/']])['nickname'];
        abort_unless($user->email_verified_at !== null && $user->created_at->gt(now()->subDays(7)), 403);
        $referrer = User::query()->where('nickname', $name)->where('account_status', 'active')->whereNotNull('consented_at')
            ->whereNotNull('email_verified_at')->where('created_at', '<', $user->created_at)->value('id');
        abort_if($referrer === null || $referrer === $user->id, 404);
        $created = DB::table('full_referrals')->insertOrIgnore(['user_id' => $user->id, 'referrer_id' => $referrer, 'created_at' => now()]);
        if ($created) {
            app(MemberNotices::class)->record($referrer, 'full_referral', 'full-referral:'.$user->id);
        }

        return ApiResponse::success(['saved' => true]);
    }

    public function reaction(Request $request, DiscussionGroup $group, int $message, FullFeatures $features, DiscussionAccess $access): JsonResponse
    {
        $features->authorize($request->user(), 'gamification');
        $access->active($group, $request->user());
        $row = DB::table('discussion_messages')->whereNull('deleted_at')->where('group_id', $group->id)->where('id', $message)->first();
        abort_if($row === null || ($row->user_id !== null && app(PrivateChatAccess::class)
            ->blocked($request->user()->id, $row->user_id)), 404);
        app(FullReactions::class)->put($request, 'group', $row);

        return ApiResponse::success(['saved' => true]);
    }
}
