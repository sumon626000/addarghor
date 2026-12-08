<?php

namespace App\Http\Controllers;

use App\Admin\SensitiveAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OwnerCommunityController
{
    public function index(Request $request)
    {
        $this->owner($request);
        $posts = DB::table('adda_board_posts')->where('state', '<>', 'private')
            ->orderByRaw("CASE WHEN state = 'pending' THEN 0 ELSE 1 END")->orderByDesc('id')->paginate(20);
        return response()->view('owner-community', compact('posts'))->header('Cache-Control', 'no-store');
    }

    public function create(Request $request)
    {
        $this->owner($request);
        $data = $request->validate([
            'kind' => 'required|in:announcement,question,discussion,poll,reading',
            'title_bn' => 'required|string|max:160', 'title_en' => 'required|string|max:160',
            'body_bn' => 'required|string|max:3000', 'body_en' => 'required|string|max:3000',
            'options_bn' => 'required_if:kind,poll|nullable|string|max:600',
            'options_en' => 'required_if:kind,poll|nullable|string|max:600',
            'event_id' => 'required_if:kind,reading|nullable|integer|min:1',
            'group_id' => 'nullable|integer|min:1',
            'pinned' => 'sometimes|boolean',
            'reason' => 'required|string|max:500', 'password' => 'required|string|max:1024',
        ]);
        SensitiveAction::verify($request->user(), $data['password']);
        $options = null;
        if ($data['kind'] === 'poll') {
            $lines = fn ($key) => array_values(array_filter(array_map('trim', preg_split('/\R/u', $data[$key])),
                fn ($line) => $line !== ''));
            $bn = $lines('options_bn');
            $en = $lines('options_en');
            if (count($bn) !== count($en) || count($bn) < 2 || count($bn) > 6 ||
                count(array_unique($bn)) !== count($bn) || count(array_unique($en)) !== count($en)) {
                throw ValidationException::withMessages(['options_bn' => __('board.options_error')]);
            }
            $options = array_map(fn ($b, $e) => ['bn' => $b, 'en' => $e], $bn, $en);
        }
        DB::transaction(function () use ($request, $data, $options) {
            $event = $data['event_id'] ?? null;
            $group = $data['group_id'] ?? null;
            if ($event !== null) {
                abort_unless(DB::table('adda_events')->where('id', $event)->where('state', 'published')->where('starts_at', '>', time())->exists(), 422);
            }
            if ($group !== null) {
                abort_unless(DB::table('adda_chat_groups')->where('id', $group)->where('enabled', true)->exists(), 422);
            }
            $id = DB::table('adda_board_posts')->insertGetId($request->only(['kind', 'title_bn', 'title_en', 'body_bn', 'body_en'])
                + ['state' => 'published', 'options' => $options === null ? null : json_encode($options, JSON_THROW_ON_ERROR),
                    'event_id' => $event, 'group_id' => $group, 'pinned' => $data['pinned'] ?? false,
                    'created_at' => now(), 'updated_at' => now()]);
            $this->audit($request, $id, 'create', $data['reason'], null, 'published');
        }, 3);
        return back()->with('status', __('board.saved'));
    }

    public function change(Request $request, int $post)
    {
        $this->owner($request);
        $data = $request->validate(['action' => 'required|in:approve,hide,pin,unpin',
            'reason' => 'required|string|max:500', 'password' => 'required|string|max:1024']);
        SensitiveAction::verify($request->user(), $data['password']);
        DB::transaction(function () use ($request, $post, $data) {
            $query = DB::table('adda_board_posts')->where('id', $post)->where('state', '<>', 'private');
            $row = $query->lockForUpdate()->first();
            abort_unless($row, 404);
            $action = $data['action'];
            $state = $row->state;
            if ($action === 'approve') {
                abort_unless($state === 'pending', 409);
                $state = 'published';
            } elseif ($action === 'hide') {
                abort_unless(in_array($state, ['pending', 'published'], true), 409);
                $state = 'hidden';
            } elseif (in_array($action, ['pin', 'unpin'], true)) {
                abort_unless($state === 'published', 409);
            }
            $pinned = $state === 'published' && ($action === 'pin' || ($action !== 'unpin' && $row->pinned));
            $query->update(['state' => $state, 'pinned' => $pinned, 'updated_at' => now()]);
            if ($action === 'hide') {
                DB::table('adda_notifications')->where('dedup_key', 'board-reading:'.$post)
                    ->where('available_at', '>', now())->delete();
            }
            $this->audit($request, $post, $action, $data['reason'], $row->state, $state);
        }, 3);
        return back()->with('status', __('board.saved'));
    }

    private function audit(Request $request, int $id, string $action, string $reason, ?string $before, string $after): void
    {
        DB::table('admin_action_log')->insert([
            'admin_id' => $request->user()->id, 'member_id' => 0, 'action' => 'board.'.$action, 'reason' => $reason,
            'before' => json_encode(['post' => $id, 'state' => $before], JSON_THROW_ON_ERROR),
            'after' => json_encode(['post' => $id, 'state' => $after], JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }

    private function owner(Request $request): void
    {
        abort_unless(config('adda.admin_enabled') && config('adda.community_board_enabled') &&
            $request->user()?->enabled && $request->user()?->role === 'owner', 403);
    }
}
