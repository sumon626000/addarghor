<?php

namespace App\Http\Controllers;

use App\Moderation\ReportedContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MemberReportController
{
    public function index(Request $request)
    {
        $uid = $this->uid($request);
        $input = $request->validate(['id' => 'sometimes|integer|min:1']);
        $reports = DB::table('adda_moderation_reports')->where('reporter_id', $uid)
            ->when(isset($input['id']), fn ($q) => $q->where('id', $input['id']))->latest('id')
            ->paginate(30, ['id','scope','evidence','state','created_at','updated_at']);
        return response()->json($reports)->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request)
    {
        $data = $request->validate([
            'scope' => 'required|in:group,direct,community,group_member',
            'context_id' => 'required_unless:scope,community|nullable|integer|min:1',
            'target_id' => 'required|integer|min:1',
            'evidence' => 'sometimes|in:text,photo',
            'reason' => 'required|string|max:500',
        ]);
        return $this->record($request, $data['scope'], (int) ($data['context_id'] ?? 0),
            (int) $data['target_id'], $data['evidence'] ?? 'text', $data['reason']);
    }

    public function board(Request $request, int $post)
    {
        $reason = $request->validate(['reason' => 'required|string|max:500'])['reason'];
        return $this->record($request, 'community', 0, $post, 'text', $reason);
    }

    private function record(Request $request, string $scope, int $context, int $target, string $evidence, string $reason)
    {
        $uid = $this->uid($request);
        abort_if($evidence === 'photo' && !in_array($scope, ['group', 'direct'], true), 422);
        if (in_array($scope, ['group','group_member'], true)) {
            abort_unless(config('adda.group_chat_enabled') && $this->eligible($uid), 403);
            abort_unless(DB::table('adda_chat_members as gm')->join('adda_chat_groups as g', 'g.id', '=', 'gm.group_id')
                ->where('g.id', $context)->where('g.enabled', true)->where('gm.user_id', $uid)->exists(), 404);
        } elseif ($scope === 'direct') {
            abort_unless(config('adda.direct_chat_enabled') && (int) config('adda.direct_chat_retention_days') > 0 && $this->eligible($uid), 403);
            $thread = DB::table('adda_direct_threads')->where('id', $context)->where('state', 'accepted')
                ->where(fn ($q) => $q->where('first_id', $uid)->orWhere('second_id', $uid))->first();
            abort_unless($thread, 404);
            $peer = (int) $thread->first_id === $uid ? (int) $thread->second_id : (int) $thread->first_id;
            abort_unless($this->eligible($peer), 403);
        } else {
            abort_unless(config('adda.community_board_enabled'), 404);
            $context = 0;
        }

        if ($scope === 'group_member') {
            $subject = DB::table('adda_chat_members')->where(['group_id' => $context, 'user_id' => $target])->value('user_id');
            abort_unless($subject, 404);
        } elseif ($scope === 'community') {
            $row = ReportedContent::scope($scope, $context, $target)->where('state', 'published')->first(['user_id']);
            abort_unless($row, 404);
            $subject = $row->user_id;
        } elseif ($scope === 'group') {
            $row = ReportedContent::scope($scope, $context, $target)->whereNull('hidden_at')->first(['user_id', 'photo_digest', 'photo_hidden_at']);
            abort_unless($row && ($evidence !== 'photo' || ($row->photo_digest && !$row->photo_hidden_at)), 404);
            $subject = $row->user_id;
        } else {
            $row = ReportedContent::scope($scope, $context, $target)->whereNull('hidden_at')->first(['sender_id', 'photo_digest', 'photo_hidden_at']);
            abort_unless($row && ($evidence !== 'photo' || ($row->photo_digest && !$row->photo_hidden_at)), 404);
            $subject = $row->sender_id;
        }

        abort_if((int) $subject === $uid, 422);
        $key = ['reporter_id' => $uid, 'scope' => $scope, 'context_id' => $context, 'target_id' => $target, 'evidence' => $evidence];
        DB::table('adda_moderation_reports')->insertOrIgnore($key + [
            'subject_id' => $subject, 'reason' => $reason, 'state' => 'submitted', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $report = DB::table('adda_moderation_reports')->where($key)->first(['id', 'state']);
        return response()->json($report, 202)->header('Cache-Control', 'private, no-store');
    }

    private function uid(Request $request): int
    {
        return (int) $request->attributes->get('adda_user_id');
    }

    private function eligible(int $uid): bool
    {
        $now = time();
        return DB::table('adda_users as u')->join('adda_entitlements as e', 'e.user_id', '=', 'u.id')
            ->where('u.id', $uid)->where('u.verified', true)->where('u.account_state', 'active')
            ->where('e.cancelled', false)->where('e.starts_at', '<=', $now)->where('e.ends_at', '>', $now)->exists();
    }
}
