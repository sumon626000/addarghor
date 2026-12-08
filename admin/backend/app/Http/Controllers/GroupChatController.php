<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

final class GroupChatController
{
    public function index(Request $request): JsonResponse
    {
        $member = $this->allowedMember($request);
        return $this->response(['data' => $this->groups($member)
            ->orderBy('g.id')->get(['g.id', 'g.name_bn', 'g.name_en'])]);
    }

    public function info(Request $request, int $group)
    {
        $member = $this->allowedMember($request);
        $row = $this->groups($member)->where('g.id', $group)->first(['g.id', 'g.name_bn', 'g.name_en']);
        abort_unless($row, 404);
        return $this->response((array) $row);
    }

    public function roster(Request $request, int $group)
    {
        $member = $this->allowedMember($request);
        $this->requireGroup($group, $member);
        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:80'], 'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'summary' => ['sometimes', 'boolean'],
        ]);
        $now = time();
        $members = DB::table('adda_chat_members as gm')->join('adda_users as u', 'u.id', '=', 'gm.user_id')
            ->leftJoin('adda_preferences as prefs', 'prefs.user_id', '=', 'u.id')
            ->leftJoin('adda_presence as presence', 'presence.user_id', '=', 'u.id')
            ->leftJoin('adda_direct_threads as blocked', function ($join) use ($member) {
                $join->where('blocked.state', 'blocked')
                    ->whereRaw('blocked.first_id = LEAST(gm.user_id, ?) AND blocked.second_id = GREATEST(gm.user_id, ?)', [$member, $member]);
            })
            ->where('gm.group_id', $group)->where('u.verified', true)
            ->whereIn('u.account_state', ['registered', 'active', 'expired']);
        $visible = 'prefs.show_presence = 1 AND blocked.id IS NULL';
        $total = (clone $members)->count();
        $online = (clone $members)->whereRaw($visible)->whereBetween('presence.seen_at', [$now - 120, $now])->count();
        if ($request->boolean('summary')) {
            return $this->response(['total' => $total, 'online' => $online]);
        }
        $query = trim($filters['q'] ?? '');
        if ($query !== '') {
            $members->where('u.nickname', 'like', '%'.$query.'%');
        }
        $rows = $members->select('u.id', 'u.nickname', 'gm.role')
            ->selectRaw("CASE WHEN $visible THEN presence.seen_at END as last_seen")
            ->selectRaw("CASE WHEN $visible AND presence.seen_at BETWEEN ? AND ? THEN 1 ELSE 0 END as online", [$now - 120, $now])
            ->selectRaw("CASE WHEN u.avatar_path IS NOT NULL AND u.avatar_visibility = 'groups' THEN u.id END as avatar_member")
            ->orderByDesc('online')->orderBy('u.nickname')->orderBy('u.id')->paginate(30)
            ->through(fn ($row) => [
                'id' => (int) $row->id, 'nickname' => $row->nickname, 'role' => $row->role,
                'mine' => (int) $row->id === $member, 'online' => (bool) $row->online,
                'last_seen' => $row->last_seen === null ? null : (int) $row->last_seen,
                'avatar_member' => $row->avatar_member === null ? null : (int) $row->avatar_member,
            ]);
        return $this->response(['total' => $total, 'online' => $online, 'members' => $rows]);
    }

    public function messages(Request $request, int $group): JsonResponse
    {
        $member = $this->allowedMember($request);
        $this->requireGroup($group, $member);
        $filters = $request->validate(['before' => ['sometimes', 'integer', 'min:1'], 'around' => ['sometimes', 'integer', 'min:1'], 'moderation_since' => ['sometimes','integer','min:0']]);
        if (isset($filters['around'])) {
            abort_unless(DB::table('adda_chat_messages')->where('group_id', $group)
                ->where('id', $filters['around'])->exists(), 404);
        }
        $rows = DB::table('adda_chat_messages as m')
            ->join('adda_users as u', 'u.id', '=', 'm.user_id')
            ->where('m.group_id', $group)
            ->when(isset($filters['before']), fn ($query) => $query->where('m.id', '<', $filters['before']))
            ->when(isset($filters['around']), fn ($query) => $query->where('m.id', '<=', $filters['around']))
            ->orderByDesc('m.id')->limit(41)
            ->get(['m.id', 'm.body', 'm.user_id', 'm.created_at', 'u.nickname', 'u.avatar_path', 'u.avatar_visibility', 'm.sticker', 'm.photo_digest', 'm.hidden_at', 'm.photo_hidden_at']);
        $page = $rows->take(40);
        $reactions = ChatReactions::forPage('group', $page, $member);
        $now = time();
        $hidden = DB::table('adda_chat_messages')->where('group_id', $group)
            ->whereBetween('hidden_at', [(int) ($filters['moderation_since'] ?? $now), $now])->limit(501)->pluck('id');
        $hiddenPhotos = DB::table('adda_chat_messages')->where('group_id', $group)
            ->whereBetween('photo_hidden_at', [(int) ($filters['moderation_since'] ?? $now), $now])->limit(501)->pluck('id');
        return $this->response([
            'data' => $page->map(fn ($row) => [
                'id' => $row->id, 'body' => $row->hidden_at ? '' : $row->body, 'removed' => (bool) $row->hidden_at, 'mine' => (int) $row->user_id === $member,
                'nickname' => $row->nickname, 'created_at' => $row->created_at,
                'reactions' => $row->hidden_at ? [] : $reactions->get($row->id, []),
                'sticker' => $row->hidden_at ? null : $row->sticker, 'has_photo' => !$row->hidden_at && !$row->photo_hidden_at && $row->photo_digest !== null,
                'photo_removed' => (bool) $row->photo_hidden_at,
                'avatar_member' => $row->avatar_path && $row->avatar_visibility === 'groups'
                    ? (int) $row->user_id : null,
            ])->values(),
            'muted_until' => \App\Moderation\ReportedContent::muteUntil('group', $group, $member),
            'moderation_time' => $now, 'hidden_ids' => $hidden->take(500)->values(), 'hidden_photo_ids' => $hiddenPhotos->take(500)->values(),
            'reset_history' => $hidden->count() > 500 || $hiddenPhotos->count() > 500,
            'before' => $rows->count() > 40 ? $page->last()->id : null,
        ]);
    }

    public function avatar(Request $request, int $group, int $author, ProfileAvatarController $avatars)
    {
        $member = $this->allowedMember($request);
        $this->requireGroup($group, $member);

        $path = $this->groups($author)->join('adda_users as u', 'u.id', '=', 'mg.user_id')
            ->where('g.id', $group)->where('u.avatar_visibility', 'groups')
            ->where('u.verified', true)->whereIn('u.account_state', ['registered', 'active', 'expired'])
            ->value('u.avatar_path');

        return $avatars->serve($path);
    }

    public function react(Request $request, int $group, int $message)
    {
        $member = $this->allowedMember($request);
        $this->requireGroup($group, $member);
        abort_unless(DB::table('adda_chat_messages')->where('group_id', $group)->where('id', $message)->whereNull('hidden_at')->exists(), 404);
        return ChatReactions::change($request, 'group', $message, $member);
    }

    public function photo(Request $request, int $group, int $message)
    {
        $member = $this->allowedMember($request);
        $this->requireGroup($group, $member);
        return ChatPayload::image(DB::table('adda_chat_messages')
            ->where('group_id', $group)->where('id', $message)->whereNull('hidden_at')->whereNull('photo_hidden_at')->value('photo_base64'));
    }

    public function send(Request $request, int $group): JsonResponse
    {
        $member = $this->allowedMember($request);
        $this->requireGroup($group, $member);

        $limitKey = 'group-chat-send:'.$member;
        abort_if(RateLimiter::tooManyAttempts($limitKey, 15), 429);
        RateLimiter::hit($limitKey, 60);

        [$clientId, $payload] = ChatPayload::read($request);
        return DB::transaction(function () use ($group, $member, $clientId, $payload) {
            abort_unless($this->groups($member)->where('g.id', $group)->lockForUpdate()->first(['g.id']), 404);
            abort_if(\App\Moderation\ReportedContent::muted('group', $group, $member), 403);
            $query = DB::table('adda_chat_messages')->where([
                'group_id' => $group, 'user_id' => $member, 'client_id' => $clientId,
            ]);
            $record = $query->first(['id', 'body', 'photo_digest', 'sticker']);
            if ($record) {
                ChatPayload::assertRetry($record, $payload);
                return $this->response(['id' => $record->id]);
            }
            $id = DB::table('adda_chat_messages')->insertGetId([
                'group_id' => $group, 'user_id' => $member, 'client_id' => $clientId,
                'created_at' => now(),
            ] + $payload);
            \App\Notifications\InboxAlerts::group($member, $group, $id);
            return $this->response(['id' => $id], 201);
        }, 3);
    }

    private function allowedMember(Request $request): int
    {
        abort_unless(config('adda.group_chat_enabled'), 404);
        $member = (int) $request->attributes->get('adda_user_id');
        $now = time();
        abort_unless(DB::table('adda_entitlements')->where('user_id', $member)->where('cancelled', false)
            ->where('starts_at', '<=', $now)->where('ends_at', '>', $now)->exists(), 403);
        return $member;
    }

    private function groups(int $member): Builder
    {
        return DB::table('adda_chat_groups as g')->join('adda_chat_members as mg', 'mg.group_id', '=', 'g.id')
            ->where('mg.user_id', $member)->where('g.enabled', true);
    }

    private function requireGroup(int $group, int $member): void
    {
        abort_unless($this->groups($member)->where('g.id', $group)->exists(), 404);
    }

    private function response(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store');
    }
}
