<?php

namespace App\Http\Controllers;

use App\Security\FirebaseIdentity;
use App\Security\PhoneIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AccountSecurityController
{
    public function index(Request $request)
    {
        $uid = (int) $request->attributes->get('adda_user_id');
        $digest = (string) $request->attributes->get('adda_session_digest');
        DB::table('adda_sessions')->where('user_id', $uid)->where('revoked', false)->where('expires_at', '>', time())
            ->whereNull('public_id')->pluck('token_digest')->each(fn ($token) =>
                DB::table('adda_sessions')->where('token_digest', $token)->whereNull('public_id')->update(['public_id' => (string) Str::uuid()]));
        $sessions = DB::table('adda_sessions')->where('user_id', $uid)->where('revoked', false)->where('expires_at', '>', time())
            ->orderByRaw('token_digest = ? desc', [$digest])->orderByDesc('last_seen_at')->orderBy('public_id')
            ->paginate(25, ['public_id', 'device_label', 'last_seen_at', 'expires_at', 'token_digest'])
            ->through(fn ($session) => [
                'id' => $session->public_id, 'device' => $session->device_label,
                'last_seen_at' => $session->last_seen_at ? (int) $session->last_seen_at : null,
                'expires_at' => (int) $session->expires_at, 'current' => hash_equals($digest, $session->token_digest),
            ]);
        $changes = DB::table('adda_identity_change_requests')->where('user_id', $uid)->orderByDesc('updated_at')
            ->get(['kind', 'state', 'updated_at']);
        $deletion = DB::table('adda_deletion_requests')->where('user_id', $uid)->first(['state', 'updated_at']);
        return response()->json(compact('sessions', 'changes', 'deletion'))->header('Cache-Control', 'private, no-store');
    }

    public function revoke(Request $request, string $device)
    {
        $uid = (int) $request->attributes->get('adda_user_id');
        $current = (string) $request->attributes->get('adda_session_digest');
        DB::transaction(function () use ($uid, $current, $device) {
            DB::table('adda_users')->where('id', $uid)->lockForUpdate()->first();
            $query = DB::table('adda_sessions')->where('user_id', $uid)->where('public_id', $device);
            $target = $query->lockForUpdate()->first(['token_digest', 'revoked']);
            abort_unless($target, 404);
            abort_if(hash_equals($current, $target->token_digest), 409);
            if (!$target->revoked) $query->update(['revoked' => true, 'revoked_at' => time()]);
            DB::table('adda_push_devices')->where('user_id', $uid)->where('session_digest', $target->token_digest)->delete();
        }, 3);
        return response()->noContent();
    }

    public function changeIdentity(Request $request, FirebaseIdentity $firebase)
    {
        $data = $request->validate([
            'kind' => 'required|in:phone,google', 'value' => 'required|string|max:254',
            'id_token' => 'required|string|max:8192',
        ]);
        $uid = (int) $request->attributes->get('adda_user_id');
        $session = (string) $request->attributes->get('adda_session_digest');
        $user = DB::table('adda_users')->where('id', $uid)->first(['firebase_uid', 'phone', 'email']);
        abort_unless($user && !str_starts_with($user->firebase_uid, 'demo-'), 403);
        $value = trim($data['value']);
        try {
            if ($data['kind'] === 'phone') $value = PhoneIdentity::normalize($value);
            else abort_unless(filter_var($value, FILTER_VALIDATE_EMAIL), 422);
        } catch (\InvalidArgumentException) {
            abort(422);
        }
        abort_if($value === ($data['kind'] === 'phone' ? $user->phone : $user->email), 422);
        $firebase->requireRecent($data['id_token'], $user->firebase_uid);
        DB::transaction(function () use ($uid, $session, $data, $value) {
            DB::table('adda_users')->where('id', $uid)->lockForUpdate()->first();
            abort_unless(DB::table('adda_sessions')->where('token_digest', $session)->where('user_id', $uid)
                ->where('revoked', false)->where('expires_at', '>', time())->exists(), 401);
            $key = ['user_id' => $uid, 'kind' => $data['kind']];
            $query = DB::table('adda_identity_change_requests')->where($key);
            $existing = $query->lockForUpdate()->first();
            if ($existing && in_array($existing->state, ['pending','reviewing'], true)) {
                abort_unless(hash_equals(Crypt::decryptString($existing->encrypted_value), $value), 409);
                return;
            }
            $change = ['encrypted_value' => Crypt::encryptString($value), 'state' => 'pending', 'updated_at' => now()];
            if ($existing) $query->update($change);
            else DB::table('adda_identity_change_requests')->insert($key + $change + ['created_at' => now()]);
        }, 3);
        return response()->json(['state' => 'pending'], 202)->header('Cache-Control', 'private, no-store');
    }
}
