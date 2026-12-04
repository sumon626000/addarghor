<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebasePush
{
    public function enabled(): bool
    {
        $project = config('push.project');

        return is_string($project) && preg_match('/\A[a-z0-9-]+\z/', $project) === 1
            && is_string(config('push.credentials')) && is_readable(config('push.credentials'));
    }

    public function send(string $token, int $notice, string $title, string $body, string $channel): bool
    {
        $project = config('push.project');
        $access = Cache::remember('fcm-access:'.$project, now()->addMinutes(45), function (): string {
            $credentials = new ServiceAccountCredentials(
                ['https://www.googleapis.com/auth/firebase.messaging'], config('push.credentials'),
            );
            $accessToken = $credentials->fetchAuthToken()['access_token'] ?? null;
            if (! is_string($accessToken)) {
                throw new RuntimeException('Firebase authorization failed.');
            }

            return $accessToken;
        });
        $response = Http::withToken($access)->connectTimeout(3)->timeout(6)
            ->post('https://fcm.googleapis.com/v1/projects/'.$project.'/messages:send', [
                'message' => [
                    'token' => $token,
                    'notification' => compact('title', 'body'),
                    'data' => ['notice_id' => (string) $notice],
                    'android' => ['notification' => ['channel_id' => $channel, 'tag' => 'notice-'.$notice]],
                ],
            ]);
        foreach ($response->json('error.details', []) as $detail) {
            if (($detail['errorCode'] ?? null) === 'UNREGISTERED') {
                return false;
            }
        }
        if (! $response->successful()) {
            throw new RuntimeException('Firebase delivery failed with HTTP '.$response->status().'.');
        }

        return true;
    }
}
