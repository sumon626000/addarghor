<?php

namespace App\Http\Controllers;

use App\Security\PhoneIdentity;
use App\Security\SessionPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Database\UniqueConstraintViolationException;

final class MemberPasswordController
{
    public function register(Request $request)
    {
        $request->merge(['username' => strtolower(trim((string) $request->string('username')))]);
        $data = $request->validate([
            'username' => ['required', 'string', 'regex:/\A[a-z][a-z0-9_.-]{2,63}\z/'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ]);
        if (strlen($data['password']) > 72) {
            throw \Illuminate\Validation\ValidationException::withMessages(['password' => 'Use at most 72 bytes.']);
        }
        $hash = Hash::make($data['password']);
        try {
            DB::transaction(function () use ($data, $hash) {
                // This credential belongs to a new account. A phone can only be linked after verification.
                $id = DB::table('adda_users')->insertGetId([
                    'firebase_uid' => 'local-password:'.Str::uuid(),
                    'account_state' => 'registered', 'verified' => true,
                    'nickname' => $data['username'],
                ]);
                DB::table('adda_onboarding')->insert(['user_id' => $id, 'interests' => '[]']);
                DB::table('adda_member_passwords')->insert([
                    'user_id' => $id, 'username' => $data['username'], 'password_hash' => $hash,
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['code' => 'username_unavailable'], 409)->header('Cache-Control', 'no-store');
        }
        return response()->json(['created' => true], 201)->header('Cache-Control', 'no-store');
    }

    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:80',
            'password' => 'required|string|max:72',
            'device_id' => ['sometimes', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
            'device_label' => 'sometimes|nullable|string|max:80',
        ]);
        $identifier = strtolower(trim($data['identifier']));
        try {
            $phone = PhoneIdentity::normalize($identifier);
        } catch (\InvalidArgumentException) {
            $phone = null;
        }
        $limit = 'member-password:'.hash('sha256', $phone ?? $identifier);
        abort_if(RateLimiter::tooManyAttempts($limit, 8), 429);
        RateLimiter::hit($limit, 300);

        $response = DB::transaction(function () use ($data, $identifier, $phone) {
            $row = DB::table('adda_users as u')->join('adda_member_passwords as p', 'p.user_id', '=', 'u.id')
                ->when($phone !== null, fn ($q) => $q->where('u.phone', $phone), fn ($q) => $q->where('p.username', $identifier))
                ->lockForUpdate()->first(['u.id', 'u.account_state', 'u.verified', 'p.password_hash']);
            // A dummy hash keeps unknown identifiers on the same verification path.
            $hash = $row->password_hash ?? '$2y$12$B8y9BFDkPCfLSw8uxY6meulrTbxhnNR5UBMD4kL3KzV7SqwvUO2Cq';
            $valid = strlen($data['password']) <= 72 && password_verify($data['password'], $hash);
            $now = time();
            if (!$row || !$valid || !SessionPolicy::allows($row->account_state, (bool) $row->verified, false, $now + 1, $now)) {
                return response()->json(['code' => 'unauthenticated'], 401);
            }
            $device = isset($data['device_id']) ? hash('sha256', $data['device_id']) : null;
            if ($device !== null) {
                DB::table('adda_sessions')->where('user_id', $row->id)->where('device_digest', $device)
                    ->where('revoked', false)->update(['revoked' => true]);
            }
            $token = SessionPolicy::issueToken();
            DB::table('adda_sessions')->insert([
                'token_digest' => SessionPolicy::tokenDigest($token), 'user_id' => $row->id,
                'expires_at' => $now + 2592000, 'revoked' => false, 'public_id' => (string) Str::uuid(),
                'device_digest' => $device, 'device_label' => $data['device_label'] ?? null, 'last_seen_at' => $now,
            ]);
            return response()->json(['token' => $token, 'expires_in' => 2592000]);
        }, 3);
        if ($response->isSuccessful()) {
            RateLimiter::clear($limit);
        }
        return $response->header('Cache-Control', 'no-store');
    }
}
