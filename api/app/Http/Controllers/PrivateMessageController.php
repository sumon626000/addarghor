<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\ChatTextPolicy;
use App\Services\FullReactions;
use App\Services\PrivateChatAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrivateMessageController
{
    public function index(Request $request, int $id, PrivateChatAccess $access): JsonResponse
    {
        $thread = $this->accepted($access, $request, $id);
        $member = $request->user();
        $peer = User::query()->findOrFail($access->other($thread, $member->id));
        $data = $request->validate(['before' => ['sometimes', 'integer', 'min:1'], 'q' => ['sometimes', 'string', 'max:120']]);
        $needle = strtr(mb_strtolower($data['q'] ?? ''), ['!' => '!!', '%' => '!%', '_' => '!_']);
        $page = $this->messages($id)
            ->when(isset($data['before']), fn (Builder $query) => $query->where('message.id', '<', $data['before']))
            ->when($needle !== '', fn (Builder $query) => $query->whereRaw("lower(message.body) like ? escape '!'", ['%'.$needle.'%']))
            ->orderByDesc('message.id')->limit(31)->get();
        $first = $thread->first_user_id === $member->id;
        if (! isset($data['q']) && ! isset($data['before']) && $member->share_receipts && $page->isNotEmpty()) {
            $field = $first ? 'first_seen' : 'second_seen';
            DB::table('private_threads')->where('id', $id)->where($field, '<', $page->first()->id)->update([$field => $page->first()->id]);
        }
        $seen = $peer->share_receipts ? ($first ? $thread->second_seen : $thread->first_seen) : 0;
        $typing = $first ? $thread->second_typing : $thread->first_typing;
        $visible = $page->take(30);
        $reactions = app(FullReactions::class)->counts('private', $visible, $member);
        $items = $visible->map(fn ($row) => $this->payload($row, $member->id, (int) $seen) + [
            'reactions' => $reactions[$row->id] ?? [],
        ])->values();

        return ApiResponse::success(['items' => $items, 'before' => $page->count() > 30 ? $items->last()['id'] : null,
            'typing' => $peer->share_typing && $typing !== null && Carbon::parse($typing)->isAfter(now()->subSeconds(8))],
            headers: ['Cache-Control' => 'no-store']);
    }

    public function send(Request $request, int $id, PrivateChatAccess $access, ChatTextPolicy $policy): JsonResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:1000'], 'client_id' => ['required', 'uuid'],
            'reply_to' => ['nullable', 'integer', 'min:1'], 'member_id' => ['required', 'integer', 'min:1']]);
        if ($request->files->count() || array_diff(array_keys($request->all()), ['body', 'client_id', 'reply_to', 'member_id'])) {
            throw ValidationException::withMessages(['body' => __('groups.text_only')]);
        }
        $member = $request->user();
        abort_if((int) $data['member_id'] !== $member->id, 403);
        $message = DB::transaction(function () use ($request, $id, $access, $policy, $data, $member): int {
            $thread = $this->accepted($access, $request, $id, true);
            $key = strtolower($data['client_id']);
            $existing = DB::table('private_messages')->where('thread_id', $id)->where('client_id', $key)->where('user_id', $member->id)->value('id');
            if ($existing !== null) {
                return (int) $existing;
            }
            $policy->validate($data['body'], $member);
            abort_if(isset($data['reply_to']) && ! $this->messages($id)->where('message.id', $data['reply_to'])->exists(), 422);
            $message = DB::table('private_messages')->insertGetId([
                'thread_id' => $id, 'user_id' => $member->id, 'client_id' => $key, 'body' => $data['body'],
                'reply_to' => $data['reply_to'] ?? null, 'created_at' => now(),
            ]);
            DB::table('private_threads')->where('id', $id)->update(['updated_at' => now(),
                ($thread->first_user_id === $member->id ? 'first_typing' : 'second_typing') => null]);

            return $message;
        }, 3);
        $row = $this->messages($id)->where('message.id', $message)->first();

        return ApiResponse::success($row ? $this->payload($row, $member->id, 0) : ['id' => $message, 'deleted' => true]);
    }

    public function typing(Request $request, int $id, PrivateChatAccess $access): JsonResponse
    {
        $thread = $this->accepted($access, $request, $id);
        if ($request->user()->share_typing) {
            $field = $thread->first_user_id === $request->user()->id ? 'first_typing' : 'second_typing';
            DB::table('private_threads')->where('id', $id)->update([$field => now()]);
        }

        return ApiResponse::success(['typing' => (bool) $request->user()->share_typing]);
    }

    public function delete(Request $request, int $id, int $message, PrivateChatAccess $access): JsonResponse
    {
        DB::transaction(function () use ($request, $id, $message, $access): void {
            $this->accepted($access, $request, $id, true);
            $query = DB::table('private_messages')->where('thread_id', $id)->where('id', $message)->where('user_id', $request->user()->id);
            abort_unless((clone $query)->exists(), 404);
            $query->whereNull('deleted_at')->update(['deleted_at' => now(), 'body' => '']);
        }, 3);

        return ApiResponse::success(['deleted' => true]);
    }

    public function report(Request $request, int $id, int $message, PrivateChatAccess $access): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        DB::transaction(function () use ($request, $id, $message, $access, $reason): void {
            $this->accepted($access, $request, $id, true);
            $row = $this->messages($id)->where('message.id', $message)->first();
            abort_if($row === null || $row->user_id === $request->user()->id, 404);
            DB::table('private_reports')->insertOrIgnore(['message_id' => $message, 'reporter_id' => $request->user()->id,
                'reason' => $reason, 'snapshot' => $row->body, 'created_at' => now()]);
        }, 3);

        return ApiResponse::success(['reported' => true]);
    }

    public function reaction(Request $request, int $id, int $message, PrivateChatAccess $access, FullReactions $reactions): JsonResponse
    {
        DB::transaction(function () use ($request, $id, $message, $access, $reactions): void {
            $this->accepted($access, $request, $id, true);
            $row = $this->messages($id)->where('message.id', $message)->first();
            abort_if($row === null, 404);
            $reactions->put($request, 'private', $row);
        }, 3);

        return ApiResponse::success(['saved' => true]);
    }

    private function accepted(PrivateChatAccess $access, Request $request, int $id, bool $write = false): object
    {
        $thread = $access->thread($request->user(), $id, $write);
        abort_unless($thread->status === 'accepted', 403);

        return $thread;
    }

    private function messages(int $id): Builder
    {
        return DB::table('private_messages as message')->where('message.thread_id', $id)->whereNull('message.deleted_at')
            ->leftJoin('private_messages as reply', fn ($join) => $join->on('reply.id', '=', 'message.reply_to')->whereNull('reply.deleted_at'))
            ->select(['message.id', 'message.user_id', 'message.client_id', 'message.body', 'message.reply_to', 'message.created_at', 'reply.body as reply_body']);
    }

    private function payload(object $row, int $member, int $seen): array
    {
        return ['id' => $row->id, 'mine' => $row->user_id === $member, 'client_id' => $row->client_id,
            'body' => $row->body, 'reply_to' => $row->reply_to, 'seen' => $row->user_id === $member && $row->id <= $seen,
            'replied_body' => $row->reply_body === null ? null : mb_substr($row->reply_body, 0, 120), 'created_at' => $row->created_at];
    }
}
