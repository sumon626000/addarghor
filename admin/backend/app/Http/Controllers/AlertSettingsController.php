<?php

namespace App\Http\Controllers;

use App\Security\SessionPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class AlertSettingsController
{
    public function index(Request $request)
    {
        $uid = (int) $request->attributes->get('adda_user_id');
        $settings = DB::table('adda_alert_preferences')->where('user_id', $uid)->first();
        $muted = DB::table('adda_group_mutes')->where('user_id', $uid)->pluck('group_id');
        $groups = DB::table('adda_chat_groups as g')->join('adda_chat_members as gm', 'gm.group_id', '=', 'g.id')
            ->where('gm.user_id', $uid)->where('g.enabled', true)->orderBy('g.id')->get(['g.id', 'g.name_bn', 'g.name_en']);
        return response()->json([
            'chat' => (bool) ($settings->chat ?? true), 'reminders' => (bool) ($settings->reminders ?? true),
            'support' => (bool) ($settings->support ?? true), 'books' => (bool) ($settings->books ?? false),
            'quiet_start' => isset($settings->quiet_start) ? (int) $settings->quiet_start : null,
            'quiet_end' => isset($settings->quiet_end) ? (int) $settings->quiet_end : null,
            'groups' => $groups, 'muted' => $muted, 'push_enabled' => (bool) config('services.fcm.enabled'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request)
    {
        $uid = (int) $request->attributes->get('adda_user_id');
        $data = $request->validate([
            'chat' => 'required|boolean', 'reminders' => 'required|boolean', 'support' => 'required|boolean',
            'books' => 'required|boolean', 'quiet_start' => 'present|nullable|integer|min:0|max:1439',
            'quiet_end' => 'present|nullable|integer|min:0|max:1439',
        ]);
        abort_if(($data['quiet_start'] === null) !== ($data['quiet_end'] === null) ||
            ($data['quiet_start'] !== null && (int) $data['quiet_start'] === (int) $data['quiet_end']), 422);
        DB::table('adda_alert_preferences')->upsert([['user_id' => $uid] + $data], ['user_id'], array_keys($data));
        return $this->index($request);
    }

    public function mute(Request $request, int $group)
    {
        $uid = (int) $request->attributes->get('adda_user_id');
        $muted = $request->validate(['muted' => 'required|boolean'])['muted'];
        $key = ['user_id' => $uid, 'group_id' => $group];
        abort_unless(DB::table('adda_chat_members')->where($key)->exists(), 404);
        if ($muted) {
            DB::table('adda_group_mutes')->insertOrIgnore($key);
        } else {
            DB::table('adda_group_mutes')->where($key)->delete();
        }
        return response()->noContent();
    }

    public function register(Request $request)
    {
        abort_unless(config('services.fcm.enabled'), 404);
        $token = $request->validate(['token' => ['required','string','regex:/\A[A-Za-z0-9_:\-]{20,4096}\z/']])['token'];
        $uid = (int) $request->attributes->get('adda_user_id');
        $session = SessionPolicy::tokenDigest($request->bearerToken());
        $digest = hash('sha256', $token);
        DB::transaction(function () use ($uid, $session, $digest, $token) {
            DB::table('adda_users')->where('id', $uid)->lockForUpdate()->first();
            abort_unless(DB::table('adda_sessions')->where('token_digest', $session)
                ->where('user_id', $uid)->where('revoked', false)->where('expires_at', '>', time())->exists(), 401);
            DB::table('adda_push_devices')->where('token_digest', $digest)->where('user_id', '<>', $uid)->delete();
            DB::table('adda_push_devices')->updateOrInsert(['user_id' => $uid], [
                'session_digest' => $session, 'token_digest' => $digest,
                'encrypted_token' => Crypt::encryptString($token), 'updated_at' => now(),
            ]);
        }, 3);
        return response()->noContent();
    }
}
