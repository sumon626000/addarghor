<?php

namespace App\Http\Controllers;

use App\Security\PhoneIdentity;
use App\Security\FirebaseIdentity;
use App\Security\SessionPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class IdentityController
{
    public function exchange(Request $request, FirebaseIdentity $firebase)
    {
        $data = $request->validate([
            'id_token' => 'required|string|max:8192',
            'device_id' => ['sometimes','string','regex:/\A[a-f0-9]{64}\z/'],
            'device_label' => 'sometimes|nullable|string|max:80',
        ]);
        $identity = $firebase->lookup($data['id_token']);
        $authTime = $firebase->authTime($data['id_token']);
        $device = isset($data['device_id']) ? hash('sha256', $data['device_id']) : null;
        $label = trim($data['device_label'] ?? '');

        $phone = null;
        $email = $this->googleEmail($identity);
        if (!empty($identity['phoneNumber'])) {
            try {
                $phone = PhoneIdentity::normalize($identity['phoneNumber']);
            } catch (\InvalidArgumentException $error) {
                return response()->json(['code' => 'invalid_phone'], 422);
            }
        }
        if ($phone === null && $email === null) {
            return response()->json(['code' => 'unauthenticated'], 401);
        }

        return DB::transaction(function () use ($identity, $phone, $email, $device, $label, $authTime) {
            $user = DB::table('adda_users')->where('firebase_uid', $identity['localId'])->lockForUpdate()->first();
            if (!$user) {
                if ($phone !== null && DB::table('adda_users')->where('phone', $phone)->exists()) {
                    return response()->json(['code' => 'identity_conflict'], 409);
                }
                $id = DB::table('adda_users')->insertGetId([
                    'firebase_uid' => $identity['localId'], 'phone' => $phone, 'email' => $email,
                    'account_state' => 'registered', 'verified' => true,
                ]);
                DB::table('adda_onboarding')->insert(['user_id' => $id, 'interests' => '[]']);
            } else {
                if (($user->phone !== null && $user->phone !== $phone) ||
                    !SessionPolicy::allows($user->account_state, (bool) $user->verified, false, time() + 1, time())) {
                    return response()->json(['code' => 'forbidden'], 403);
                }
                if ($user->phone === null && $phone !== null &&
                    DB::table('adda_users')->where('phone', $phone)->exists()) {
                    return response()->json(['code' => 'identity_conflict'], 409);
                }
                DB::table('adda_users')->where('id', $user->id)->update([
                    'phone' => $user->phone ?? $phone,
                    'email' => $email ?? $user->email,
                ]);
                $id = $user->id;
            }

            $revoked = DB::table('adda_sessions')->where('user_id', $id)->max('revoked_at');
            abort_if($revoked !== null && $authTime <= (int) $revoked, 403);
            DB::table('adda_sessions')->where('user_id', $id)
                ->when($device !== null, fn ($query) => $query->where('device_digest', $device))
                ->where('revoked', false)->update(['revoked' => true]);
            $token = SessionPolicy::issueToken();
            DB::table('adda_sessions')->insert([
                'token_digest' => SessionPolicy::tokenDigest($token), 'user_id' => $id,
                'expires_at' => time() + 2592000, 'revoked' => false,
                'public_id' => (string) Str::uuid(), 'device_digest' => $device,
                'device_label' => $label !== '' ? $label : null, 'last_seen_at' => time(),
            ]);
            return response()->json(['token' => $token, 'expires_in' => 2592000]);
        }, 3);
    }

    private function googleEmail(array $identity): ?string
    {
        $email = $identity['email'] ?? null;
        if (($identity['emailVerified'] ?? false) !== true || !is_string($email) ||
            strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        foreach ($identity['providerUserInfo'] ?? [] as $provider) {
            if (($provider['providerId'] ?? '') === 'google.com' &&
                strcasecmp((string) ($provider['email'] ?? ''), $email) === 0) {
                return $email;
            }
        }
        return null;
    }

    public function me(Request $request)
    {
        return response()->json(DB::table('adda_users')->where('id', $request->attributes->get('adda_user_id'))
            ->first(['id', 'phone', 'account_state']));
    }

    public function logout(Request $request)
    {
        DB::table('adda_sessions')->where('token_digest', SessionPolicy::tokenDigest($request->bearerToken()))
            ->where('revoked', false)->update(['revoked' => true, 'revoked_at' => time()]);
        return response()->json(['saved' => true])->header('Cache-Control', 'no-store');
    }
}
