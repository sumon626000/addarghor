<?php

namespace App\Http\Controllers;

use App\Security\SessionPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GuestSessionController
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['device_key' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/']]);
        $digest = SessionPolicy::tokenDigest($data['device_key']);
        $uid = 'guest-device:'.$digest;

        return DB::transaction(function () use ($uid, $digest) {
            $now = time();
            DB::table('adda_users')->insertOrIgnore([
                'firebase_uid' => $uid, 'nickname' => 'Guest',
                'account_state' => 'registered', 'verified' => true,
            ]);
            $user = DB::table('adda_users')->where('firebase_uid', $uid)->lockForUpdate()->first();
            abort_unless($user && SessionPolicy::allows($user->account_state, (bool) $user->verified, false, $now + 1, $now), 403);
            DB::table('adda_onboarding')->insertOrIgnore(['user_id' => $user->id, 'interests' => '[]']);
            DB::table('adda_sessions')->where('user_id', $user->id)->where('device_digest', $digest)
                ->where('revoked', false)->update(['revoked' => true]);
            $token = SessionPolicy::issueToken();
            $ttl = 2592000;
            DB::table('adda_sessions')->insert([
                'token_digest' => SessionPolicy::tokenDigest($token), 'user_id' => $user->id,
                'expires_at' => $now + $ttl, 'revoked' => false, 'public_id' => (string) Str::uuid(),
                'device_digest' => $digest, 'device_label' => 'Guest device', 'last_seen_at' => $now,
            ]);
            return response()->json(['token' => $token, 'expires_in' => $ttl])->header('Cache-Control', 'no-store');
        }, 3);
    }
}
