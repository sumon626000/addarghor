<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;

final class CommunityBoardController
{
    public function index(Request $request)
    {
        $uid = $this->member($request);
        $filters = $request->validate(['locale' => 'sometimes|in:bn,en', 'scope' => 'sometimes|in:board,mine',
            'page' => 'sometimes|integer|min:1|max:10000', 'post' => 'sometimes|integer|min:1']);
        $locale = $filters['locale'] ?? 'bn';
        $mine = ($filters['scope'] ?? 'board') === 'mine';
        $page = DB::table('adda_board_posts')
            ->when($mine, fn ($q) => $q->where('user_id', $uid)->where('kind', 'deed'),
                fn ($q) => $q->where('state', 'published'))
            ->when(isset($filters['post']), fn ($q) => $q->where('id', $filters['post']))
            ->orderByDesc('pinned')->orderByDesc('id')->paginate(20);
        $ids = $page->getCollection()->pluck('id');
        $votes = DB::table('adda_board_votes')->whereIn('post_id', $ids)
            ->select('post_id', 'choice')->selectRaw('COUNT(*) as total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) as mine', [$uid])
            ->groupBy('post_id', 'choice')->get()->groupBy('post_id');
        $eventIds = $page->getCollection()->pluck('event_id')->filter();
        $events = DB::table('adda_events')->whereIn('id', $eventIds)->where('state', 'published')
            ->get(['id', 'starts_at', "title_$locale as title"])->keyBy('id');
        $groups = DB::table('adda_chat_groups as groups')
            ->leftJoin('adda_chat_members as gm', fn ($join) =>
                $join->on('gm.group_id', '=', 'groups.id')->where('gm.user_id', $uid))
            ->leftJoin('adda_chat_join_requests as jr', fn ($join) =>
                $join->on('jr.group_id', '=', 'groups.id')->where('jr.user_id', $uid))
            ->where('groups.enabled', true)
            ->whereIn('groups.id', $page->getCollection()->pluck('group_id')->filter())
            ->get(['groups.id', "groups.name_$locale as title", 'gm.user_id as member_id', 'jr.state as request_state'])->keyBy('id');
        $canDiscuss = $this->eligibleForGroup($uid);
        $reminders = DB::table('adda_notifications')->where('user_id', $uid)->whereIn('dedup_key',
            $ids->map(fn ($id) => $this->reminderKey($id)))->pluck('dedup_key')->all();

        return $this->response($page->through(function ($post) use ($mine, $uid, $locale, $votes, $events, $groups, $canDiscuss, $reminders) {
            $private = $mine && $post->state === 'private' ? $this->deedPayload($post) : [];
            return [
            'id' => (int) $post->id, 'kind' => $post->kind, 'state' => $post->state, 'pinned' => (bool) $post->pinned,
            'title' => $private['title'] ?? $post->{"title_$locale"}, 'body' => $private['body'] ?? $post->{"body_$locale"},
            'options' => $post->options ? array_column(json_decode($post->options, true, flags: JSON_THROW_ON_ERROR), $locale) : [],
            'votes' => $votes->get($post->id, []), 'own' => (int) $post->user_id === $uid,
            'event' => $events->get($post->event_id),
            'group' => $canDiscuss && ($group = $groups->get($post->group_id)) ? [
                'id' => (int) $group->id, 'title' => $group->title,
                'member' => $group->member_id !== null, 'request_state' => $group->request_state,
            ] : null,
            'reminder' => in_array($this->reminderKey($post->id), $reminders, true),
            ];
        }));
    }

    public function vote(Request $request, int $post)
    {
        $uid = $this->member($request);
        $choice = (int) $request->validate(['choice' => 'required|integer|min:0|max:5'])['choice'];
        return DB::transaction(function () use ($uid, $post, $choice) {
            $row = $this->visible($post)->where('kind', 'poll')->lockForUpdate()->first();
            abort_unless($row, 404);
            $options = json_decode($row->options, true, flags: JSON_THROW_ON_ERROR);
            abort_unless(isset($options[$choice]), 422);
            $identity = ['post_id' => $post, 'user_id' => $uid];
            DB::table('adda_board_votes')->insertOrIgnore($identity + ['choice' => $choice]);
            abort_unless((int) DB::table('adda_board_votes')->where($identity)->value('choice') === $choice, 409);
            return $this->response(['saved' => true]);
        }, 3);
    }

    public function reminder(Request $request, int $post)
    {
        $uid = $this->member($request);
        $enabled = $request->validate(['enabled' => 'required|boolean'])['enabled'];
        return DB::transaction(function () use ($uid, $post, $enabled) {
            $row = $this->visible($post)->where('kind', 'reading')->lockForUpdate()->first();
            abort_unless($row, 404);
            $identity = ['user_id' => $uid, 'dedup_key' => $this->reminderKey($post)];
            if (!$enabled) {
                DB::table('adda_notifications')->where($identity)->where('available_at', '>', now())->delete();
                return $this->response(['saved' => true]);
            }
            $event = DB::table('adda_events')->where('id', $row->event_id)->where('state', 'published')->first();
            abort_unless($event && $event->starts_at > time(), 409);
            $at = max(time(), (int) $event->starts_at - 1800);
            DB::table('adda_notifications')->insertOrIgnore($identity + [
                'title_bn' => 'পাঠচক্র মনে করিয়ে দেওয়া', 'title_en' => 'Reading circle reminder',
                'body_bn' => $event->title_bn, 'body_en' => $event->title_en,
                'available_at' => now()->setTimestamp($at),
            ] + \App\Notifications\InboxAlerts::fields('board', $post, now()->setTimestamp($at)));
            return $this->response(['saved' => true]);
        }, 3);
    }

    public function deed(Request $request)
    {
        $uid = $this->member($request);
        $data = $request->validate(['request_id' => 'required|uuid', 'title' => 'required|string|max:160',
            'body' => 'required|string|max:3000']);
        $key = ['user_id' => $uid, 'request_id' => $data['request_id']];
        DB::table('adda_board_posts')->insertOrIgnore($key + [
            'kind' => 'deed', 'state' => 'private', 'title_bn' => '', 'title_en' => '',
            'body_bn' => '', 'body_en' => '', 'private_payload' => Crypt::encryptString(json_encode([
                'title' => $data['title'], 'body' => $data['body'],
            ], JSON_THROW_ON_ERROR)), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $row = DB::table('adda_board_posts')->where($key)->first();
        abort_unless($row && $this->deedPayload($row) === ['title' => $data['title'], 'body' => $data['body']], 409);
        return $this->response(['id' => (int) $row->id]);
    }

    public function share(Request $request, int $post)
    {
        $uid = $this->member($request);
        $data = $request->validate(['share' => 'required|boolean']);
        return DB::transaction(function () use ($uid, $post, $data) {
            $query = DB::table('adda_board_posts')->where(['id' => $post, 'user_id' => $uid, 'kind' => 'deed']);
            $row = $query->lockForUpdate()->first();
            abort_unless($row, 404);
            abort_if($row->state === 'hidden', 409);
            $state = $data['share'] ? (in_array($row->state, ['pending', 'published'], true) ? $row->state : 'pending') : 'private';
            $payload = $state === 'private' ? ['title' => '', 'body' => ''] : $this->deedPayload($row);
            $query->update(['state' => $state, 'pinned' => $state === 'published' && $row->pinned,
                'title_bn' => $payload['title'], 'title_en' => $payload['title'],
                'body_bn' => $payload['body'], 'body_en' => $payload['body'], 'updated_at' => now()]);
            return $this->response(['state' => $state]);
        }, 3);
    }

    public function joinDiscussion(Request $request, int $post)
    {
        $uid = $this->member($request);
        abort_unless($this->eligibleForGroup($uid), 403);
        return DB::transaction(function () use ($post, $uid) {
            $row = $this->visible($post)->lockForUpdate()->first();
            abort_unless($row?->group_id, 404);
            $group = (int) $row->group_id;
            abort_unless(DB::table('adda_chat_groups')->where('id', $group)->where('enabled', true)->lockForUpdate()->first(), 404);
            $identity = ['group_id' => $group, 'user_id' => $uid];
            if (DB::table('adda_chat_members')->where($identity)->exists()) {
                return $this->response(['state' => 'approved']);
            }
            DB::table('adda_chat_join_requests')->insertOrIgnore($identity + [
                'state' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $this->response(['state' => DB::table('adda_chat_join_requests')->where($identity)->value('state')]);
        }, 3);
    }

    private function eligibleForGroup(int $uid): bool
    {
        return config('adda.group_chat_enabled') && DB::table('adda_entitlements')->where('user_id', $uid)
            ->where('cancelled', false)->where('starts_at', '<=', time())->where('ends_at', '>', time())->exists();
    }

    private function deedPayload(object $row): array
    {
        return json_decode(Crypt::decryptString($row->private_payload), true, flags: JSON_THROW_ON_ERROR);
    }

    private function member(Request $request): int
    {
        abort_unless(config('adda.community_board_enabled'), 404);
        return (int) $request->attributes->get('adda_user_id');
    }

    private function visible(int $id)
    {
        return DB::table('adda_board_posts')->where(['id' => $id, 'state' => 'published']);
    }

    private function reminderKey(int $id): string
    {
        return 'board-reading:'.$id;
    }

    private function response(mixed $data)
    {
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
