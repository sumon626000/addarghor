<?php

namespace App\Security;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class FirebaseIdentity
{
    public function lookup(string $token): array
    {
        $key = config('adda.firebase_api_key');
        abort_unless(is_string($key) && $key !== '', 503);
        try {
            $response = Http::timeout(10)->post(
                'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key='.rawurlencode($key),
                ['idToken' => $token],
            );
        } catch (ConnectionException) {
            abort(503);
        }
        $identity = $response->json('users.0');
        abort_unless($response->successful() && is_array($identity) && !empty($identity['localId']) &&
            empty($identity['disabled']), 401);
        return $identity;
    }

    public function requireRecent(string $token, string $uid): void
    {
        // Decode auth_time only after the project's Firebase API has verified the token.
        $identity = $this->lookup($token);
        abort_unless(hash_equals($uid, (string) $identity['localId']), 403);
        $this->authTime($token);
    }

    public function authTime(string $verifiedToken): int
    {
        $parts = explode('.', $verifiedToken);
        $payload = count($parts) === 3 ? base64_decode(strtr($parts[1], '-_', '+/'), true) : false;
        $claims = is_string($payload) ? json_decode($payload, true) : null;
        $authTime = is_array($claims) ? ($claims['auth_time'] ?? null) : null;
        abort_unless(is_int($authTime) && $authTime >= time() - 300 && $authTime <= time() + 30, 403);
        return $authTime;
    }
}
