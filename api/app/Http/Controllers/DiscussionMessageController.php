<?php

namespace App\Http\Controllers;

use App\Events\DiscussionChanged;
use App\Http\Responses\ApiResponse;
use App\Models\DiscussionGroup;
use App\Services\ChatTextPolicy;
use App\Services\DiscussionAccess;
use App\Services\FullReactions;
use App\Services\MemberNotices;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiscussionMessageController
{
    public function index(Request $request, DiscussionGroup $group, DiscussionAccess $access): JsonResponse
    {
        $entry = $access->active($group, $request->user());
        $before = $request->validate(['before' => ['sometimes', 'integer', 'min:1']])['before'] ?? null;
        $visible = $this->messages($group, $request->user()->id)->whereNotExists(fn ($query) => $query->selectRaw('1')->from('member_blocks')
            ->where(fn ($pair) => $pair->where('user_id', $request->user()->id)->whereColumn('blocked_user_id', 'message.user_id'))
            ->orWhere(fn ($pair) => $pair->where('blocked_user_id', $request->user()->id)->whereColumn('user_id', 'message.user_id')));
        $rows = (clone $visible)->when($before !== null, fn (Builder $q) => $q->where('message.id', '<', $before))
            ->orderByDesc('message.id')->limit(31)->get();
        $page = $rows->take(30);
        $reactions = app(FullReactions::class)->counts('group', $page, $request->user());
        if ($before === null && $page->isNotEmpty()) {
            $access->entries($group, $request->user()->id)->where('read_message_id', '<', $page->first()->id)
                ->update(['read_message_id' => $page->first()->id]);
        }
        $pinned = $group->pinned_message_id === null ? null : (clone $visible)->where('message.id', $group->pinned_message_id)->first();

        return ApiResponse::success(['items' => $page->map(fn ($row) => $this->payload($row, $request->user()->id) + [
            'reactions' => $reactions[$row->id] ?? [],
        ])->values(),
            'before' => $rows->count() > 30 ? $page->last()->id : null,
            'pinned' => $pinned ? $this->payload($pinned, $request->user()->id) : null,
            'muted' => (bool) $entry->notifications_muted, 'muted_until' => $entry->muted_until,
            'slow_seconds' => $group->slow_seconds], headers: ['Cache-Control' => 'no-store']);
    }

    public function send(Request $request, DiscussionGroup $group, DiscussionAccess $access): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:1000'],
            'client_id' => ['required', 'uuid'], 'reply_to' => ['nullable', 'integer', 'min:1'],
            'member_id' => ['sometimes', 'integer', 'min:1']]);
        if ($request->files->count() > 0 || array_diff(array_keys($request->all()), ['body', 'client_id', 'reply_to', 'member_id'])) {
            throw ValidationException::withMessages(['body' => __('groups.text_only')]);
        }
        $member = $request->user();
        abort_if(isset($data['member_id']) && (int) $data['member_id'] !== $member->id, 403);
        $message = DB::transaction(function () use ($group, $member, $data, $access) {
            $group = DiscussionGroup::query()->lockForUpdate()->findOrFail($group->id);
            $access->active($group, $member);
            $membership = $access->entries($group, $member->id)->lockForUpdate()->first();
            $clientId = strtolower($data['client_id']);
            $existing = DB::table('discussion_messages')->where('group_id', $group->id)->where('user_id', $member->id)
                ->where('client_id', $clientId)->value('id');
            if ($existing !== null) {
                return $existing;
            }
            app(ChatTextPolicy::class)->validate($data['body'], $member);
            abort_if($membership->muted_until !== null && Carbon::parse($membership->muted_until)->isFuture(), 403);
            abort_if($group->slow_seconds > 0 && $membership->last_sent_at !== null
                && Carbon::parse($membership->last_sent_at)->addSeconds($group->slow_seconds)->isFuture(), 429);
            if (isset($data['reply_to'])) {
                abort_unless($this->messages($group)->where('message.id', $data['reply_to'])->exists(), 422);
            }
            preg_match_all('/(?<![a-z0-9_])@([a-z0-9_]{3,20})(?![a-z0-9_])/i', $data['body'], $handles);
            $mentions = $group->members()->wherePivot('status', 'approved')->wherePivot('notifications_muted', false)
                ->where('users.id', '!=', $member->id)->where('account_status', 'active')
                ->whereIn('users.nickname', array_unique(array_map('strtolower', $handles[1])))->pluck('users.nickname', 'users.id');
            $id = DB::table('discussion_messages')->insertGetId([
                'group_id' => $group->id, 'user_id' => $member->id, 'client_id' => $clientId,
                'body' => $data['body'], 'reply_to' => $data['reply_to'] ?? null,
                'mentions' => json_encode($mentions->values(), JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
            $access->entries($group, $member->id)->update(['last_sent_at' => now()]);
            foreach ($mentions->keys() as $recipient) {
                app(MemberNotices::class)->record($recipient, 'group_mention', 'group-mention:'.$id, $group->id);
            }
            DiscussionChanged::dispatch($group->id);

            return $id;
        }, 3);
        $row = $this->messages($group, $member->id)->where('message.id', $message)->first();
        if ($row === null) {
            return ApiResponse::success(['id' => $message, 'deleted' => true]);
        }

        return ApiResponse::success($this->payload($row, $member->id));
    }

    public function delete(Request $request, DiscussionGroup $group, int $id, DiscussionAccess $access): JsonResponse
    {
        $access->active($group, $request->user());
        DB::transaction(function () use ($group, $request, $id): void {
            $current = DiscussionGroup::query()->lockForUpdate()->findOrFail($group->id);
            app(DiscussionAccess::class)->active($current, $request->user());
            $row = DB::table('discussion_messages')->where('group_id', $group->id)->where('id', $id)
                ->where('user_id', $request->user()->id);
            abort_unless((clone $row)->exists(), 404);
            if ($row->whereNull('deleted_at')->update(['deleted_at' => now(), 'body' => '', 'mentions' => '[]'])) {
                if ($current->pinned_message_id === $id) {
                    $current->forceFill(['pinned_message_id' => null])->save();
                }
                DiscussionChanged::dispatch($group->id);
            }
        });

        return ApiResponse::success(['deleted' => true]);
    }

    public function report(Request $request, DiscussionGroup $group, int $id, DiscussionAccess $access): JsonResponse
    {
        $access->active($group, $request->user());
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        DB::transaction(function () use ($request, $group, $id, $data, $access): void {
            $group = DiscussionGroup::query()->lockForUpdate()->findOrFail($group->id);
            $access->active($group, $request->user());
            $message = DB::table('discussion_messages')->where('group_id', $group->id)->where('id', $id)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            abort_if($message === null || $message->user_id === $request->user()->id, 404);
            DB::table('discussion_reports')->insertOrIgnore(['message_id' => $id, 'user_id' => $request->user()->id,
                'reason' => $data['reason'], 'message_snapshot' => $message->body, 'created_at' => now()]);
        });

        return ApiResponse::success(['reported' => true]);
    }

    private function messages(DiscussionGroup $group, ?int $viewer = null): Builder
    {
        return DB::table('discussion_messages as message')->leftJoin('users as author', 'author.id', '=', 'message.user_id')
            ->leftJoin('discussion_messages as parent', function ($join) use ($viewer): void {
                $join->on('parent.id', '=', 'message.reply_to')->whereNull('parent.deleted_at');
                if ($viewer !== null) {
                    $join->whereNotExists(fn ($blocks) => $blocks->selectRaw('1')->from('member_blocks')
                        ->where(fn ($pair) => $pair->where('user_id', $viewer)->whereColumn('blocked_user_id', 'parent.user_id'))
                        ->orWhere(fn ($pair) => $pair->where('blocked_user_id', $viewer)->whereColumn('user_id', 'parent.user_id')));
                }
            })->where('message.group_id', $group->id)->whereNull('message.deleted_at')
            ->select(['message.id', 'message.user_id', 'message.client_id', 'message.body', 'message.mentions',
                'message.created_at', 'message.reply_to', 'author.nickname', 'parent.body as replied_body']);
    }

    private function payload(object $row, int $member): array
    {
        return ['id' => $row->id, 'client_id' => $row->client_id, 'body' => $row->body, 'mentions' => json_decode($row->mentions, true),
            'mine' => $row->user_id === $member, 'nickname' => $row->nickname, 'created_at' => $row->created_at,
            'reply_to' => $row->reply_to, 'replied_body' => $row->replied_body === null ? null : mb_substr($row->replied_body, 0, 120)];
    }
}
