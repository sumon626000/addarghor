<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\DiscussionGroup;
use App\Services\DiscussionAccess;
use App\Services\PublicConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscussionGroupController
{
    public function index(Request $request, DiscussionAccess $access): JsonResponse
    {
        $access->member($request->user());
        $member = $request->user()->id;
        $groups = DiscussionGroup::query()->where('published', true)
            ->withCount(['members as member_count' => fn ($query) => $query->where('discussion_members.status', 'approved')])
            ->addSelect(['my_status' => DB::table('discussion_members')->select('status')->where('user_id', $member)
                ->whereColumn('group_id', 'discussion_groups.id')])
            ->addSelect(['unread_count' => DB::table('discussion_messages as message')
                ->join('discussion_members as participant', 'participant.group_id', '=', 'message.group_id')
                ->whereColumn('message.group_id', 'discussion_groups.id')
                ->where('participant.user_id', $member)->where('participant.status', 'approved')
                ->whereColumn('message.id', '>', 'participant.read_message_id')
                ->where('message.user_id', '!=', $member)->whereNull('message.deleted_at')->selectRaw('count(*)')])
            ->when($request->boolean('mine'), fn ($query) => $query->whereHas('members',
                fn ($members) => $members->where('users.id', $member)->where('discussion_members.status', 'approved')))
            ->orderBy('id')->paginate(25);

        return ApiResponse::success(['items' => $groups->items(), 'next_page' => $groups->hasMorePages() ? $groups->currentPage() + 1 : null,
            'can_create' => $this->canCreate()]);
    }

    public function create(Request $request, DiscussionAccess $access): JsonResponse
    {
        $access->member($request->user());
        abort_unless($this->canCreate(), 403);
        $data = $request->validate([
            'title' => ['required', 'array:en,bn'], 'title.*' => ['required', 'string', 'max:120'],
            'description' => ['required', 'array:en,bn'], 'description.*' => ['required', 'string', 'max:2000'],
            'title.en' => ['required'], 'title.bn' => ['required'], 'description.en' => ['required'], 'description.bn' => ['required'],
        ]);
        $group = DB::transaction(function () use ($data, $request): DiscussionGroup {
            $group = new DiscussionGroup($data + ['capacity' => 50, 'published' => true, 'slow_seconds' => 0]);
            $group->owner_id = $request->user()->id;
            $group->save();
            $group->members()->attach($group->owner_id, ['status' => 'approved']);

            return $group;
        });

        return ApiResponse::success(['id' => $group->id], 201);
    }

    public function join(Request $request, DiscussionGroup $group, DiscussionAccess $access): JsonResponse
    {
        $access->member($request->user());
        abort_unless($group->published, 404);
        $member = $request->user()->id;
        DB::table('discussion_members')->insertOrIgnore(['group_id' => $group->id, 'user_id' => $member,
            'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        $status = $access->entries($group, $member)->value('status');

        return ApiResponse::success(['status' => $status]);
    }

    public function people(Request $request, DiscussionGroup $group, DiscussionAccess $access): JsonResponse
    {
        $access->active($group, $request->user());
        $owner = $group->owner_id === $request->user()->id;
        $query = $group->members()->whereIn('discussion_members.status', $owner ? ['approved', 'pending'] : ['approved'])
            ->whereNotNull('users.nickname')->orderBy('users.nickname')->limit(250);
        $rows = $query->get(['users.id', 'users.nickname'])->map(fn ($person) => [
            'id' => $person->id, 'nickname' => $person->nickname, 'status' => $person->pivot->status,
        ]);

        return ApiResponse::success(['items' => $rows, 'can_review' => $owner]);
    }

    public function decide(Request $request, DiscussionGroup $group, int $member, DiscussionAccess $access): JsonResponse
    {
        $decision = $request->validate(['status' => ['required', 'in:approved,rejected']])['status'];
        $access->decide($group, $member, $decision, $request->user());

        return ApiResponse::success(['status' => $decision]);
    }

    public function preferences(Request $request, DiscussionGroup $group, DiscussionAccess $access): JsonResponse
    {
        $member = $access->active($group, $request->user());
        $fields = $request->validate(['muted' => ['required', 'boolean']]);
        $access->entries($group, $request->user()->id)->update(['notifications_muted' => $fields['muted']]);

        return ApiResponse::success(['muted' => (bool) $fields['muted']]);
    }

    public function realtime(Request $request, DiscussionGroup $group, DiscussionAccess $access): JsonResponse
    {
        $access->active($group, $request->user());
        $socket = $request->validate(['socket_id' => ['required', 'regex:/\A[0-9]{1,15}\.[0-9]{1,15}\z/']])['socket_id'];
        $key = config('broadcasting.connections.reverb.key');
        $secret = config('broadcasting.connections.reverb.secret');
        abort_unless(config('broadcasting.default') === 'reverb' && filled($key) && filled($secret), 503);
        $channel = 'private-discussion.'.$group->id;

        return ApiResponse::success(['channel' => $channel, 'auth' => $key.':'.hash_hmac('sha256', $socket.':'.$channel, $secret)]);
    }

    private function canCreate(): bool
    {
        $config = app(PublicConfiguration::class)->snapshot();

        return $config['launch_profile'] === 'FULL' && $config['flags']['member_can_create_groups'];
    }
}
