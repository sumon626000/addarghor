<?php

namespace App\Http\Controllers;

use App\Admin\SensitiveAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class OwnerGroupsController
{
    public function index(Request $request)
    {
        $this->owner($request);
        return view('owner-groups', [
            'groups' => DB::table('adda_chat_groups')->orderBy('id')->paginate(20),
            'chatAccess' => DB::table('adda_chat_access_settings')->where('id', 1)->first(),
            'requests' => DB::table('adda_chat_join_requests as jr')->join('adda_users as u', 'u.id', '=', 'jr.user_id')
                ->where('jr.state', 'pending')->orderBy('jr.created_at')->limit(50)
                ->get(['jr.group_id', 'jr.user_id', 'u.nickname']),
        ]);
    }

    public function save(Request $request)
    {
        $this->owner($request);
        if ($request->input('action') === 'chat_limits') {
            $data = $request->validate([
                'daily_limit' => 'required|integer|min:1|max:10000',
                'free_enabled' => 'required|boolean',
                'reason' => 'required|string|max:500',
                'password' => 'required|string|max:1024',
            ]);
            SensitiveAction::verify($request->user(), $data['password']);
            DB::transaction(function () use ($request, $data) {
                $before = DB::table('adda_chat_access_settings')->where('id', 1)->lockForUpdate()->first();
                $after = ['free_enabled' => (bool) $data['free_enabled'], 'daily_limit' => (int) $data['daily_limit']];
                DB::table('adda_chat_access_settings')->where('id', 1)->update($after);
                DB::table('admin_action_log')->insert([
                    'admin_id' => $request->user()->id, 'member_id' => 0,
                    'action' => 'chat_limits', 'reason' => $data['reason'],
                    'before' => json_encode($before), 'after' => json_encode($after), 'created_at' => now(),
                ]);
            }, 3);
            return back()->with('status', 'Chat limits saved');
        }
        $input = $request->validate([
            'action' => ['required', 'in:create,assign,remove,approve,decline'],
            'name_bn' => ['required_if:action,create', 'nullable', 'string', 'max:120'],
            'name_en' => ['required_if:action,create', 'nullable', 'string', 'max:120'],
            'group_id' => ['required_unless:action,create', 'nullable', 'integer', 'min:1'],
            'user_id' => ['required_unless:action,create', 'nullable', 'integer', 'min:1'],
            'member_role' => ['nullable', 'in:owner,moderator,member'],
            'reason' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        SensitiveAction::verify($request->user(), $input['password']);

        DB::transaction(function () use ($request, $input) {
            $action = $input['action'];
            $member = 0;
            if ($action === 'create') {
                $group = DB::table('adda_chat_groups')->insertGetId([
                    'name_bn' => $input['name_bn'], 'name_en' => $input['name_en'],
                ]);
            } else {
                $group = (int) $input['group_id'];
                $member = (int) $input['user_id'];
                abort_unless(DB::table('adda_chat_groups')->where('id', $group)->lockForUpdate()->first(), 404);
                abort_unless(DB::table('adda_users')->where('id', $member)->exists(), 404);
                $key = ['group_id' => $group, 'user_id' => $member];
                $join = DB::table('adda_chat_join_requests')->where($key);
                if (in_array($action, ['approve', 'decline'], true)) {
                    abort_unless((clone $join)->where('state', 'pending')->exists(), 409);
                }
                if (in_array($action, ['assign', 'approve'], true)) {
                    $role = $input['member_role'] ?? null;
                    if ($role === null) {
                        DB::table('adda_chat_members')->insertOrIgnore($key);
                    } else {
                        DB::table('adda_chat_members')->updateOrInsert($key, ['role' => $role]);
                    }
                    $join->update(['state' => 'approved', 'updated_at' => now()]);
                } elseif ($action === 'decline') {
                    $join->update(['state' => 'declined', 'updated_at' => now()]);
                } else {
                    DB::table('adda_chat_members')->where($key)->delete();
                    $join->update(['state' => 'declined', 'updated_at' => now()]);
                }
            }
            DB::table('admin_action_log')->insert([
                'admin_id' => $request->user()->id, 'member_id' => $member,
                'action' => 'chat_group.'.$action, 'reason' => $input['reason'],
                'before' => '{}', 'after' => json_encode(['group_id' => $group, 'role' => $input['member_role'] ?? null], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }, 3);

        return back()->with('status', 'admin.group_saved');
    }

    private function owner(Request $request): void
    {
        abort_unless(config('adda.admin_enabled') && config('adda.group_chat_enabled') &&
            $request->user()?->enabled && $request->user()?->role === 'owner', 403);
    }
}
