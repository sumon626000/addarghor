<?php

namespace App\Notifications;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class PushDelivery
{
    public function dispatch(): int
    {
        if (!config('services.fcm.enabled')) return 0;
        $path = (string) config('services.fcm.service_account_path');
        if ($path === '' || !is_readable($path)) throw new RuntimeException('FCM service account is unavailable.');
        $account = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $project = $account['project_id'] ?? '';
        if (($account['type'] ?? '') !== 'service_account' || !preg_match('/\A[a-z0-9-]+\z/', $project)) {
            throw new RuntimeException('Invalid FCM service account.');
        }
        $rows = DB::table('adda_notifications')->whereNull('pushed_at')->whereNull('read_at')
            ->where('push_after', '<=', now())->orderBy('push_after')->limit(12)->get();
        if ($rows->isEmpty()) return 0;
        $token = Cache::remember('adda:fcm:oauth:'.$project, 3000, function () use ($account) {
            $result = (new ServiceAccountCredentials('https://www.googleapis.com/auth/firebase.messaging', $account))->fetchAuthToken();
            if (empty($result['access_token'])) throw new RuntimeException('FCM authorization failed.');
            return $result['access_token'];
        });
        foreach ($rows as $row) {
            $this->send($row, $project, $token);
        }
        return $rows->count();
    }

    private function send(object $row, string $project, string $oauth): void
    {
        $notification = DB::table('adda_notifications')->where('id', $row->id)->whereNull('pushed_at');
        $device = DB::table('adda_push_devices as d')
            ->join('adda_sessions as s', 's.token_digest', '=', 'd.session_digest')->join('adda_users as u', 'u.id', '=', 'd.user_id')
            ->leftJoin('adda_preferences as p', 'p.user_id', '=', 'd.user_id')
            ->leftJoin('adda_alert_preferences as a', 'a.user_id', '=', 'd.user_id')
            ->where('d.user_id', $row->user_id)->whereColumn('s.user_id', 'd.user_id')
            ->where('s.revoked', false)->where('s.expires_at', '>', time())
            ->where('u.verified', true)->whereIn('u.account_state', ['registered','active','expired'])
            ->first(['d.encrypted_token', 'd.session_digest', 'd.token_digest', 'p.locale', 'p.notifications',
                'a.chat', 'a.reminders', 'a.support', 'a.books', 'a.quiet_start', 'a.quiet_end']);
        $category = match ($row->target_type) {
            'group_chat','direct_chat' => 'chat', 'booking','board' => 'reminders',
            'support', 'reports' => 'support', 'book' => 'books', default => null,
        };
        if (!$device || !$category || strtotime($row->available_at) < time() - 86400 ||
            !(bool) ($device->notifications ?? true) || !(bool) ($device->{$category} ?? ($category !== 'books')) ||
            !$this->allowed($row)) {
            $notification->update(['push_after' => null]);
            return;
        }
        $clock = now('Asia/Dhaka');
        $minutes = $clock->hour * 60 + $clock->minute;
        if ($device->quiet_start !== null && $device->quiet_end !== null) {
            $start = (int) $device->quiet_start;
            $end = (int) $device->quiet_end;
            $quiet = $start < $end ? $minutes >= $start && $minutes < $end : ($minutes >= $start || $minutes < $end);
            if ($quiet) {
                $wait = ($end - $minutes + 1440) % 1440;
                $notification->update(['push_after' => now()->addMinutes(max(1, $wait))]);
                return;
            }
        }
        $attempt = (int) $row->push_attempts + 1;
        $claimed = (clone $notification)->whereNull('read_at')->where('push_after', '<=', now())->update([
            'push_attempts' => $attempt, 'push_after' => now()->addMinutes(min(60, 2 ** $attempt)),
        ]);
        if (!$claimed) return;

        try {
            $response = Http::withToken($oauth)->asJson()->connectTimeout(3)->timeout(6)
                ->withOptions(['allow_redirects' => false])
                ->post("https://fcm.googleapis.com/v1/projects/$project/messages:send", ['message' => [
                    'token' => Crypt::decryptString($device->encrypted_token),
                    'notification' => [
                        'title' => $device->locale === 'en' ? 'Adda Er Ghor' : 'আড্ডার ঘর',
                        'body' => $device->locale === 'en' ? 'You have a new notification.' : 'আপনার জন্য নতুন নোটিফিকেশন আছে।',
                    ],
                    'data' => ['inbox_id' => (string) $row->id],
                    'android' => ['ttl' => '900s', 'notification' => ['tag' => 'adda-inbox-'.$row->id]],
                ]]);
            if ($response->successful()) {
                $notification->update(['pushed_at' => now(), 'push_after' => null]);
                return;
            }
            if (collect($response->json('error.details', []))->contains(fn ($detail) => ($detail['errorCode'] ?? '') === 'UNREGISTERED')) {
                DB::table('adda_push_devices')->where('user_id', $row->user_id)
                    ->where('session_digest', $device->session_digest)->where('token_digest', $device->token_digest)->delete();
                $notification->update(['push_after' => null]);
                return;
            }
        } catch (\Throwable) {
            // Keep the bounded retry schedule without recording a provider payload or token.
        }
        if ($attempt >= 5) $notification->update(['push_after' => null]);
    }

    private function allowed(object $row): bool
    {
        $id = $row->target_id;
        $uid = $row->user_id;
        return match ($row->target_type) {
            'group_chat' => config('adda.group_chat_enabled') && $this->active($uid) &&
                DB::table('adda_chat_members as gm')->join('adda_chat_groups as g', 'g.id', '=', 'gm.group_id')
                    ->where('gm.user_id', $uid)->where('g.id', $id)->where('g.enabled', true)->exists() &&
                !DB::table('adda_group_mutes')->where(['user_id' => $uid, 'group_id' => $id])->exists(),
            'direct_chat' => config('adda.direct_chat_enabled') && $this->active($uid) &&
                DB::table('adda_direct_threads')->where('id', $id)->where('state', 'accepted')
                    ->where(fn ($q) => $q->where('first_id', $uid)->orWhere('second_id', $uid))->exists(),
            'booking' => DB::table('adda_bookings as b')->join('adda_events as e', 'e.id', '=', 'b.event_id')
                ->where('b.user_id', $uid)->where('b.id', $id)->where('b.state', 'confirmed')
                ->where('e.state', 'published')->where('e.starts_at', '>', time())->exists(),
            'board' => DB::table('adda_board_posts as p')->join('adda_events as e', 'e.id', '=', 'p.event_id')
                ->where('p.id', $id)->where('p.state', 'published')->where('e.state', 'published')->where('e.starts_at', '>', time())->exists(),
            'book' => config('adda.library_enabled') && DB::table('library_books')->where('id', $id)
                ->where('published', true)->where('license_until', '>', time())->exists(),
            'support' => DB::table('adda_tickets')->where('id', $id)->where('user_id', $uid)->exists(),
            'reports' => DB::table('adda_moderation_reports')->where('id', $id)->where('reporter_id', $uid)->exists(),
            default => false,
        };
    }

    private function active(int $uid): bool
    {
        return DB::table('adda_entitlements')->where('user_id', $uid)->where('cancelled', false)
            ->where('starts_at', '<=', time())->where('ends_at', '>', time())->exists();
    }
}
