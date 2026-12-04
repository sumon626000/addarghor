<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MemberNotices
{
    public const OPTIONAL = ['adda' => true, 'announcement' => true, 'membership' => true, 'chat' => true, 'promos' => false];

    public const PREFERENCES = ['hide_preview' => true, 'quiet_start' => null, 'quiet_end' => null] + self::OPTIONAL;

    public const KINDS = [
        'booking_created', 'booking_cancelled', 'adda_changed', 'adda_cancelled', 'adda_reminder',
        'announcement', 'membership_expiry', 'membership_expired', 'payment_pending', 'payment_paid',
        'payment_failed', 'payment_refunded', 'login', 'group_mention', 'support_reply',
        'full_gift', 'full_referral', 'full_birthday', 'full_offer', 'full_new_book', 'full_new_song', 'full_reading', 'full_quote',
        'full_reaction',
    ];

    public function title(string $kind, string $locale, array $templates): string
    {
        return ($templates[$kind][$locale] ?? '') ?: __('notices.'.$kind, locale: $locale);
    }

    public function record(int $user, string $kind, string $key, ?int $reference = null): void
    {
        DB::table('member_notices')->insertOrIgnore([
            'user_id' => $user, 'kind' => $kind, 'event_key' => $key,
            'reference' => $reference, 'created_at' => now(),
        ]);
    }

    public function settings(int $user): array
    {
        $stored = DB::table('member_notice_settings')->where('user_id', $user)->first();

        $values = array_intersect_key((array) $stored, self::PREFERENCES) + self::PREFERENCES;
        foreach (array_keys(self::OPTIONAL + ['hide_preview' => true]) as $key) {
            $values[$key] = (bool) $values[$key];
        }

        return $values;
    }

    public function duringQuietHours(array $settings): bool
    {
        $start = $settings['quiet_start'];
        $end = $settings['quiet_end'];
        if ($start === null || $end === null || $start === $end) {
            return false;
        }
        $local = now('Asia/Dhaka');
        $minute = $local->hour * 60 + $local->minute;

        return $start < $end ? $minute >= $start && $minute < $end : $minute >= $start || $minute < $end;
    }

    public function category(string $kind): string
    {
        return match ($kind) {
            'booking_created', 'booking_cancelled', 'adda_changed', 'adda_cancelled', 'adda_reminder' => 'adda',
            'announcement' => 'announcement',
            'membership_expiry', 'membership_expired' => 'membership',
            'login', 'support_reply' => 'security',
            'group_mention', 'full_reaction' => 'chat',
            'full_birthday', 'full_offer', 'full_new_book', 'full_new_song', 'full_reading', 'full_quote' => 'promos',
            'full_gift', 'full_referral' => 'announcement',
            default => 'payment',
        };
    }

    public function destination(string $kind): string
    {
        if (str_starts_with($kind, 'full_')) {
            return match ($kind) {
                'full_new_song' => '/music',
                'full_reading' => '/books',
                'full_quote', 'full_birthday' => '/home',
                'full_referral' => '/full-rewards',
                'full_reaction' => '/chat',
                default => '/full-store',
            };
        }
        if ($kind === 'support_reply') {
            return '/support';
        }

        return match ($this->category($kind)) {
            'adda' => '/addas',
            'announcement' => '/announcements',
            'payment' => '/payment-history',
            'membership' => '/membership',
            'chat' => '/groups',
            default => '/account',
        };
    }
}
