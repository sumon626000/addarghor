<?php

namespace App\Http\Controllers;

use App\Admin\SensitiveAction;
use App\Models\AdminAccount;
use App\Moderation\ModerationPolicy;
use App\Moderation\ReportedContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class ModerationCenterController
{
    public function loginPage(Request $request)
    {
        abort_unless(config('adda.admin_enabled'), 404);
        if ($request->user() instanceof AdminAccount && $request->user()->enabled &&
            in_array($request->user()->role, ['owner', 'moderator'], true)) {
            return redirect()->route('moderation.index');
        }
        return response()->view('moderation-login')->header('Cache-Control', 'no-store');
    }

    public function login(Request $request)
    {
        abort_unless(config('adda.admin_enabled'), 404);
        $credentials = $request->validate(['email' => 'required|email|max:254', 'password' => 'required|string|max:1024']);
        if (!Auth::guard('web')->attempt($credentials + ['role' => 'moderator', 'enabled' => true])) {
            return back()->withErrors(['email' => __('auth.failed')])->withInput($request->only('email'));
        }
        $request->session()->regenerate();
        return redirect()->route('moderation.index');
    }

    public function logout(Request $request)
    {
        $this->actor($request);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('moderation.login');
    }

    public function index(Request $request)
    {
        if (!$request->user()) return redirect()->route('moderation.login');
        $admin = $this->actor($request);
        $input = $request->validate(['state' => 'nullable|in:submitted,reviewing,resolved,dismissed']);
        $reports = $this->visible($admin)->when($input['state'] ?? null, fn ($q, $state) => $q->where('state', $state))
            ->orderByRaw("CASE state WHEN 'submitted' THEN 0 WHEN 'reviewing' THEN 1 ELSE 2 END")->latest('id')
            ->paginate(25, ['id','scope','evidence','state','assigned_id','created_at'])->withQueryString();
        return response()->view('moderation-center', compact('reports', 'admin'))->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $id)
    {
        $admin = $this->actor($request);
        $report = $this->visible($admin)->where('id', $id)->first();
        abort_unless($report, 404);
        $evidence = null;
        if ($report->evidence === 'text') {
            if ($report->scope === 'group_member') {
                $evidence = DB::table('adda_users')->where('id', $report->target_id)->value('nickname');
            } else {
                $query = ReportedContent::scope($report->scope, $report->context_id, $report->target_id);
                $column = $report->scope === 'community' ? (app()->isLocale('bn') ? 'body_bn' : 'body_en') : 'body';
                $evidence = $query?->value($column);
            }
        }
        $moderators = $admin->role === 'owner' ? AdminAccount::query()->where('enabled', true)->where('role', 'moderator')
            ->orderBy('name')->get(['id','name']) : collect();
        $audit = DB::table('admin_action_log')->where('action', 'like', 'moderation.%')
            ->where('before->report', $report->id)->latest('id')->limit(20)
            ->get(['action', 'reason', 'created_at']);
        return response()->view('moderation-center', compact('report','admin','moderators','evidence','audit'))
            ->header('Cache-Control', 'no-store');
    }

    public function photo(Request $request, int $id)
    {
        $admin = $this->actor($request);
        $report = $this->visible($admin)->where('id', $id)->where('evidence', 'photo')->first();
        abort_unless($report && in_array($report->scope, ['group','direct'], true), 404);
        return ChatPayload::image(ReportedContent::scope($report->scope, $report->context_id, $report->target_id)
            ->value('photo_base64'));
    }

    public function createModerator(Request $request)
    {
        $admin = $this->actor($request);
        abort_unless($admin->role === 'owner', 403);
        $input = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:254|unique:admin_accounts,email',
            'moderator_password' => 'required|string|min:16|max:72', 'reason' => 'required|string|max:500',
            'password' => 'required|string|max:1024',
        ]);
        abort_if(strlen($input['moderator_password']) > 72, 422);
        SensitiveAction::verify($admin, $input['password']);
        DB::transaction(function () use ($admin, $input) {
            $created = AdminAccount::create([
                'name' => $input['name'], 'email' => $input['email'],
                'password' => $input['moderator_password'], 'role' => 'moderator', 'enabled' => true,
            ]);
            $this->audit($admin, 0, 'moderator_create', $input['reason'], [], ['moderator_id' => $created->id]);
        }, 3);
        return back()->with('status', __('moderation.saved'));
    }

    public function change(Request $request, int $id)
    {
        $admin = $this->actor($request);
        $data = $request->validate([
            'action' => 'required|in:assign,review,dismiss,resolve,remove,mute',
            'assigned_id' => 'required_if:action,assign|nullable|integer|min:1',
            'reason' => 'required|string|max:500', 'password' => 'required|string|max:1024',
        ]);
        SensitiveAction::verifyModerator($admin, $data['password']);

        DB::transaction(function () use ($admin, $id, $data) {
            $query = $this->visible($admin)->where('id', $id);
            $report = $query->lockForUpdate()->first();
            abort_unless($report, 404);
            $action = $data['action'];
            $state = $report->state;
            $assigned = $report->assigned_id;
            if ($action === 'assign') {
                abort_unless($admin->role === 'owner' && in_array($state, ['submitted','reviewing'], true), 403);
                abort_unless(AdminAccount::query()->where('enabled', true)->where('role', 'moderator')
                    ->whereKey($data['assigned_id'])->exists(), 422);
                $assigned = (int) $data['assigned_id'];
            } else {
                $next = match ($action) {'review' => 'reviewing', 'dismiss' => 'dismissed', default => 'resolved'};
                abort_unless(ModerationPolicy::transition($state, $next, true, true, $data['reason']), 409);
                if ($action === 'remove') $this->remove($report);
                if ($action === 'mute') $this->mute($report);
                $state = $next;
            }
            $query->update(['state' => $state, 'assigned_id' => $assigned, 'updated_at' => now()]);
            $this->audit($admin, (int) $report->subject_id, $action, $data['reason'],
                ['report' => $id, 'state' => $report->state, 'assigned_id' => $report->assigned_id],
                ['report' => $id, 'state' => $state, 'assigned_id' => $assigned]);
            if (in_array($state, ['resolved','dismissed'], true)) {
                $now = now();
                DB::table('adda_notifications')->insertOrIgnore([
                    'user_id' => $report->reporter_id, 'dedup_key' => 'moderation-result:'.$id,
                    'title_bn' => 'রিপোর্টের পর্যালোচনা শেষ', 'title_en' => 'Report reviewed',
                    'body_bn' => "রিপোর্ট #{$id} অ্যাকাউন্ট সেটিংসে দেখুন।",
                    'body_en' => "View report #{$id} in account settings.",
                    'available_at' => $now, 'target_type' => 'reports', 'target_id' => $id, 'push_after' => $now,
                ]);
            }
        }, 3);

        return redirect()->route('moderation.show', $id)->with('status', __('moderation.saved'));
    }

    private function remove(object $report): void
    {
        abort_unless(in_array($report->scope, ['group','direct','community'], true), 422);
        $query = ReportedContent::scope($report->scope, $report->context_id, $report->target_id);
        abort_unless((clone $query)->lockForUpdate()->first(['id']), 409);
        if ($report->scope === 'community') {
            $query->update(['state' => 'hidden', 'pinned' => false, 'updated_at' => now()]);
            DB::table('adda_notifications')->where('dedup_key', 'board-reading:'.$report->target_id)
                ->where('available_at', '>', now())->delete();
        } else {
            $field = $report->evidence === 'photo' ? 'photo_hidden_at' : 'hidden_at';
            $query->whereNull($field)->update([$field => time()]);
        }
    }

    private function mute(object $report): void
    {
        abort_unless($report->subject_id && in_array($report->scope, ['group','group_member','direct'], true), 422);
        $scope = $report->scope === 'direct' ? 'direct' : 'group';
        $table = $scope === 'direct' ? 'adda_direct_threads' : 'adda_chat_groups';
        abort_unless(DB::table($table)->where('id', $report->context_id)->lockForUpdate()->first(['id']), 409);
        $identity = ['scope' => $scope, 'context_id' => $report->context_id, 'user_id' => $report->subject_id];
        $until = DB::table('adda_chat_sanctions')->where($identity)->value('muted_until');
        DB::table('adda_chat_sanctions')->updateOrInsert($identity, ['muted_until' => max((int) $until, time() + 86400)]);
    }

    private function visible(AdminAccount $admin)
    {
        return DB::table('adda_moderation_reports')->when($admin->role !== 'owner', fn ($q) => $q->where('assigned_id', $admin->id));
    }

    private function actor(Request $request): AdminAccount
    {
        $admin = $request->user();
        abort_unless(config('adda.admin_enabled') && $admin instanceof AdminAccount && $admin->enabled &&
            in_array($admin->role, ['owner','moderator'], true), 403);
        return $admin;
    }

    private function audit(AdminAccount $admin, int $member, string $action, string $reason, array $before, array $after): void
    {
        DB::table('admin_action_log')->insert([
            'admin_id' => $admin->id, 'member_id' => $member, 'action' => 'moderation.'.$action, 'reason' => $reason,
            'before' => json_encode($before, JSON_THROW_ON_ERROR), 'after' => json_encode($after, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
