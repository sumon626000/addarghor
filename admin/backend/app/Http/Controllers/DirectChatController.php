<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

final class DirectChatController
{
    public function index(Request $request)
    {
        $member = $this->member($request);
        $rows = $this->threads($member)->orderByDesc('updated_at')->orderByDesc('id')->limit(100)->get();
        $otherIds = $rows->map(fn ($row) => (int) $row->first_id === $member ? $row->second_id : $row->first_id);
        $names = DB::table('adda_users')->whereIn('id', $otherIds)->pluck('nickname', 'id');
        return $this->response(['data' => $rows->map(fn ($row) => [
            'id' => $row->id, 'state' => $row->state,
            'incoming' => (int) $row->requested_by !== $member,
            'nickname' => $names->get((int) $row->first_id === $member ? $row->second_id : $row->first_id),
        ])]);
    }

    public function invite(Request $request)
    {
        return $this->connect($request, false);
    }

    public function blockMember(Request $request)
    {
        return $this->connect($request, true);
    }

    private function connect(Request $request, bool $block)
    {
        $member = $this->member($request);
        $input = $request->validate([
            'group_id' => 'required|integer|min:1',
            'message_id' => 'required_without:member_id|prohibits:member_id|integer|min:1',
            'member_id' => 'required_without:message_id|prohibits:message_id|integer|min:1',
        ]);
        abort_unless(config('adda.group_chat_enabled'), 404);
        $author = $input['member_id'] ?? DB::table('adda_chat_messages')->where('group_id', $input['group_id'])
            ->where('id', $input['message_id'])->whereNull('hidden_at')->value('user_id');
        abort_unless($author && (int) $author !== $member, 404);
        $peer = (int) $author;
        abort_unless($this->eligible($peer), 403);
        return DB::transaction(function () use ($member, $peer, $input, $block) {
            abort_unless(DB::table('adda_chat_groups')->where('id', $input['group_id'])
                ->where('enabled', true)->lockForUpdate()->first(), 404);
            abort_unless(DB::table('adda_chat_members')->where('group_id', $input['group_id'])
                ->whereIn('user_id', [$member, $peer])->count() === 2, 404);
            $pair = ['first_id' => min($member, $peer), 'second_id' => max($member, $peer)];
            DB::table('adda_direct_threads')->insertOrIgnore($pair + [
                'requested_by' => $member, 'state' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $thread = DB::table('adda_direct_threads')->where($pair)->lockForUpdate()->first();
            abort_unless($thread, 409);
            if ($block) {
                DB::table('adda_direct_threads')->where('id', $thread->id)->update(['state' => 'blocked', 'updated_at' => now()]);
                return $this->response(['id' => $thread->id, 'state' => 'blocked']);
            }
            abort_if(in_array($thread->state, ['blocked', 'declined'], true), 403);
            return $this->response(['id' => $thread->id, 'state' => $thread->state]);
        }, 3);
    }

    public function change(Request $request, int $thread)
    {
        $member = $this->member($request);
        $data = $request->validate(['action' => 'required|in:accept,decline,block']);
        return DB::transaction(function () use ($thread, $member, $data) {
            $row = $this->threads($member)->where('id', $thread)->lockForUpdate()->first();
            abort_unless($row, 404);
            $state = match ($data['action']) {
                'accept' => 'accepted', 'decline' => 'declined', 'block' => 'blocked',
            };
            if ($state !== 'blocked') {
                abort_unless($row->state === 'pending' && (int) $row->requested_by !== $member, 409);
            }
            DB::table('adda_direct_threads')->where('id', $thread)->update(['state' => $state, 'updated_at' => now()]);
            return $this->response(['state' => $state]);
        }, 3);
    }

    public function info(Request $request, int $thread)
    {
        $member = $this->member($request);
        $row = $this->threads($member)->where('id', $thread)->first();
        $this->requireConversation($row, $member);
        $peer = (int) $row->first_id === $member ? (int) $row->second_id : (int) $row->first_id;
        return $this->response(['id' => $thread, 'nickname' => DB::table('adda_users')->where('id', $peer)->value('nickname')]);
    }

    public function messages(Request $request, int $thread)
    {
        $member = $this->member($request);
        $row = $this->threads($member)->where('id', $thread)->first();
        $this->requireConversation($row, $member);
        $filters = $request->validate(['before' => 'sometimes|integer|min:1', 'around' => 'sometimes|integer|min:1', 'moderation_since' => 'sometimes|integer|min:0']);
        $cutoff = $this->cutoff();
        $scope = DB::table('adda_direct_messages')->where('thread_id', $thread)->where('created_at', '>=', $cutoff);
        if (isset($filters['around'])) {
            abort_unless((clone $scope)->where('id', $filters['around'])->exists(), 404);
        }
        $rows = $scope
            ->when(isset($filters['before']), fn ($query) => $query->where('id', '<', $filters['before']))
            ->when(isset($filters['around']), fn ($query) => $query->where('id', '<=', $filters['around']))
            ->orderByDesc('id')->limit(41)->get(['id', 'body', 'sender_id', 'created_at', 'sticker', 'photo_digest', 'hidden_at', 'photo_hidden_at']);
        $page = $rows->take(40);
        $reactions = ChatReactions::forPage('private', $page, $member);
        $now = time();
        $hidden = DB::table('adda_direct_messages')->where('thread_id', $thread)->where('created_at', '>=', $cutoff)
            ->whereBetween('hidden_at', [(int) ($filters['moderation_since'] ?? $now), $now])->limit(501)->pluck('id');
        $hiddenPhotos = DB::table('adda_direct_messages')->where('thread_id', $thread)->where('created_at', '>=', $cutoff)
            ->whereBetween('photo_hidden_at', [(int) ($filters['moderation_since'] ?? $now), $now])->limit(501)->pluck('id');
        return $this->response([
            'data' => $page->map(fn ($message) => [
                'id' => $message->id, 'body' => $message->hidden_at ? '' : $message->body, 'removed' => (bool) $message->hidden_at,
                'reactions' => $message->hidden_at ? [] : $reactions->get($message->id, []),
                'sticker' => $message->hidden_at ? null : $message->sticker, 'has_photo' => !$message->hidden_at && !$message->photo_hidden_at && $message->photo_digest !== null,
                'photo_removed' => (bool) $message->photo_hidden_at,
                'mine' => (int) $message->sender_id === $member,
                'created_at' => \Illuminate\Support\Carbon::parse($message->created_at)->toIso8601String(),
            ])->values(),
            'retained_from' => $cutoff->toIso8601String(),
            'muted_until' => \App\Moderation\ReportedContent::muteUntil('direct', $thread, $member),
            'moderation_time' => $now, 'hidden_ids' => $hidden->take(500)->values(), 'hidden_photo_ids' => $hiddenPhotos->take(500)->values(),
            'reset_history' => $hidden->count() > 500 || $hiddenPhotos->count() > 500,
            'before' => $rows->count() > 40 ? $page->last()->id : null,
        ]);
    }

    public function react(Request $request, int $thread, int $message)
    {
        $member = $this->member($request);
        return DB::transaction(function () use ($request, $thread, $message, $member) {
            $this->requireConversation($this->threads($member)->where('id', $thread)->lockForUpdate()->first(), $member);
            abort_unless(DB::table('adda_direct_messages')->where('thread_id', $thread)
                ->where('id', $message)->whereNull('hidden_at')->where('created_at', '>=', $this->cutoff())->exists(), 404);
            return ChatReactions::change($request, 'private', $message, $member);
        }, 3);
    }

    public function photo(Request $request, int $thread, int $message)
    {
        $member = $this->member($request);
        $this->requireConversation($this->threads($member)->where('id', $thread)->first(), $member);
        return ChatPayload::image(DB::table('adda_direct_messages')->where('thread_id', $thread)
            ->where('id', $message)->whereNull('hidden_at')->whereNull('photo_hidden_at')->where('created_at', '>=', $this->cutoff())->value('photo_base64'));
    }

    public function send(Request $request, int $thread)
    {
        $member = $this->member($request);
        $this->requireConversation($this->threads($member)->where('id', $thread)->first(), $member);
        $key = 'direct-chat-send:'.$member;
        abort_if(RateLimiter::tooManyAttempts($key, 15), 429);
        RateLimiter::hit($key, 60);

        [$clientId, $payload] = ChatPayload::read($request);
        return DB::transaction(function () use ($member, $thread, $clientId, $payload) {
            $row = $this->threads($member)->where('id', $thread)->lockForUpdate()->first();
            $this->requireConversation($row, $member);
            abort_if(\App\Moderation\ReportedContent::muted('direct', $thread, $member), 403);
            $identity = ['thread_id' => $thread, 'sender_id' => $member, 'client_id' => $clientId];
            $existing = DB::table('adda_direct_messages')->where($identity)->first(['id', 'body', 'photo_digest', 'sticker']);
            if ($existing) {
                ChatPayload::assertRetry($existing, $payload);
                return $this->response(['id' => $existing->id]);
            }
            $id = DB::table('adda_direct_messages')->insertGetId($identity + $payload + ['created_at' => now()]);
            DB::table('adda_direct_threads')->where('id', $thread)->update(['updated_at' => now()]);
            $peer = (int) $row->first_id === $member ? (int) $row->second_id : (int) $row->first_id;
            \App\Notifications\InboxAlerts::direct($peer, $thread, $id);
            return $this->response(['id' => $id], 201);
        }, 3);
    }

    private function threads(int $member): Builder
    {
        return DB::table('adda_direct_threads')->where(fn ($query) =>
            $query->where('first_id', $member)->orWhere('second_id', $member));
    }

    private function requireConversation(?object $row, int $member): void
    {
        abort_unless($row, 404);
        abort_unless($row->state === 'accepted', 403);
        $peer = (int) $row->first_id === $member ? (int) $row->second_id : (int) $row->first_id;
        abort_unless($this->eligible($peer), 403);
    }

    private function member(Request $request): int
    {
        abort_unless(config('adda.direct_chat_enabled') && (int) config('adda.direct_chat_retention_days') > 0, 404);
        $member = (int) $request->attributes->get('adda_user_id');
        abort_unless($this->eligible($member), 403);
        return $member;
    }

    private function eligible(int $member): bool
    {
        $now = time();
        return DB::table('adda_entitlements as e')->join('adda_users as u', 'u.id', '=', 'e.user_id')
            ->where('e.user_id', $member)->where('u.verified', true)->where('u.account_state', 'active')
            ->where('e.cancelled', false)->where('e.starts_at', '<=', $now)->where('e.ends_at', '>', $now)->exists();
    }

    private function cutoff()
    {
        return now()->subDays((int) config('adda.direct_chat_retention_days'));
    }

    private function response(array $data, int $status = 200)
    {
        return response()->json($data, $status)->header('Cache-Control', 'no-store');
    }
}
