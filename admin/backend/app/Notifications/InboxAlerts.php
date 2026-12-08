<?php

namespace App\Notifications;

use Illuminate\Support\Facades\DB;

final class InboxAlerts
{
    public static function fields(string $type, int $id, mixed $at): array
    {
        return ['target_type' => $type, 'target_id' => $id, 'push_after' => $at];
    }

    public static function direct(int $user, int $thread, int $message): void
    {
        $now = now();
        DB::table('adda_notifications')->insertOrIgnore([
            'user_id' => $user, 'dedup_key' => 'direct:'.$message, 'available_at' => $now,
            'title_bn' => 'ব্যক্তিগত চ্যাট', 'title_en' => 'Private chat',
            'body_bn' => 'নতুন মেসেজ এসেছে।', 'body_en' => 'A new message arrived.',
        ] + self::fields('direct_chat', $thread, $now));
    }

    public static function group(int $sender, int $group, int $message): void
    {
        $now = now();
        $users = DB::table('adda_chat_members as gm')->join('adda_users as u', 'u.id', '=', 'gm.user_id')
            ->where('gm.group_id', $group)->where('gm.user_id', '<>', $sender)
            ->where('u.verified', true)->where('u.account_state', 'active')
            ->whereNotExists(fn ($m) => $m->selectRaw('1')->from('adda_group_mutes as mute')
                ->whereColumn('mute.user_id', 'gm.user_id')->where('mute.group_id', $group))
            ->whereExists(fn ($e) => $e->selectRaw('1')->from('adda_entitlements as e')->whereColumn('e.user_id', 'gm.user_id')
                ->where('e.cancelled', false)->where('e.starts_at', '<=', time())->where('e.ends_at', '>', time()))
            ->select('gm.user_id')->selectRaw('?, ?, ?, ?, ?, ?, ?, ?, ?', [
                'group:'.$message, 'গ্রুপ চ্যাট', 'Group chat', 'গ্রুপে নতুন মেসেজ এসেছে।', 'A group has a new message.',
                $now, 'group_chat', $group, $now,
            ]);
        DB::table('adda_notifications')->insertOrIgnoreUsing([
            'user_id', 'dedup_key', 'title_bn', 'title_en', 'body_bn', 'body_en', 'available_at',
            'target_type', 'target_id', 'push_after',
        ], $users);
    }

    public static function book(int $book): void
    {
        $now = now();
        $users = DB::table('adda_alert_preferences as a')->join('adda_users as u', 'u.id', '=', 'a.user_id')
            ->where('a.books', true)->where('u.verified', true)->whereIn('u.account_state', ['registered','active','expired'])
            ->select('a.user_id')->selectRaw('?, ?, ?, ?, ?, ?, ?, ?, ?', [
                'book-release:'.$book, 'নতুন বই', 'New book', 'লাইব্রেরিতে নতুন বই প্রকাশিত হয়েছে।', 'A new book is available.',
                $now, 'book', $book, $now,
            ]);
        DB::table('adda_notifications')->insertOrIgnoreUsing([
            'user_id', 'dedup_key', 'title_bn', 'title_en', 'body_bn', 'body_en', 'available_at',
            'target_type', 'target_id', 'push_after',
        ], $users);
    }
}
