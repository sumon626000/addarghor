<?php

namespace App\Chat;

use Illuminate\Support\Facades\DB;

final class FreeChatAccess
{
    public static function paid(int $user): bool
    {
        $now = time();
        return DB::table('adda_entitlements')->where('user_id', $user)->where('cancelled', false)
            ->where('starts_at', '<=', $now)->where('ends_at', '>', $now)->exists();
    }

    public static function eligible(int $user): bool
    {
        $valid = DB::table('adda_users')->where('id', $user)->where('verified', true)
            ->whereIn('account_state', ['registered', 'active', 'expired'])->exists();
        if (!$valid) return false;
        return self::paid($user) || (bool) DB::table('adda_chat_access_settings')->where('id', 1)->value('free_enabled');
    }

    // Called inside the message transaction after the duplicate-client-id check.
    public static function consume(int $user): void
    {
        DB::table('adda_users')->where('id', $user)->lockForUpdate()->first();
        abort_unless(self::eligible($user), 403);
        if (self::paid($user)) return;
        $settings = DB::table('adda_chat_access_settings')->where('id', 1)->first();
        $day = now('Asia/Dhaka')->toDateString();
        $key = ['user_id' => $user, 'day' => $day];
        DB::table('adda_chat_daily_usage')->insertOrIgnore($key + ['sent' => 0]);
        $used = (int) DB::table('adda_chat_daily_usage')->where($key)->value('sent');
        if ($used >= (int) $settings->daily_limit) {
            $reset = now('Asia/Dhaka')->addDay()->startOfDay();
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json(['code' => 'daily_chat_limit', 'limit' => (int) $settings->daily_limit,
                    'remaining' => 0, 'resets_at' => $reset->toIso8601String()], 429)
                    ->header('Retry-After', (string) max(1, now()->diffInSeconds($reset)))
            );
        }
        DB::table('adda_chat_daily_usage')->where($key)->increment('sent');
    }
}
