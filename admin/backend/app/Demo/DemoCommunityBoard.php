<?php

namespace App\Demo;

use Illuminate\Support\Facades\DB;

final class DemoCommunityBoard
{
    public static function seed(): void
    {
        abort_unless(config('demo.enabled') && app()->environment('local', 'testing', 'staging'), 403);
        $event = DB::table('adda_events')->whereBetween('id', [900000001, 900000020])->where('state', 'published')
            ->where('starts_at', '>', time())->orderBy('starts_at')->value('id');
        $group = DB::table('adda_chat_groups')->where('id', 920010001)->where('enabled', true)->value('id');

        $rows = [
            [930000001, 'announcement', 'সদস্যদের স্বাগতম', 'Welcome to the board',
                'এই বোর্ডে পাঠচক্র ও নতুন ঘোষণার খবর পাবেন।', 'Find reading-circle updates and announcements here.'],
            [930000002, 'poll', 'পরের পাঠচক্রে কী পড়বেন?', 'What should we read next?',
                'আপনার পছন্দের একটি ধরন বেছে নিন।', 'Choose your preferred genre.'],
            [930000003, 'reading', 'সাপ্তাহিক পাঠচক্র: সন্ধ্যার জানালা', 'Weekly reading circle: The Evening Window',
                'গল্পের শেষ দৃশ্য নিয়ে একসঙ্গে আলোচনা।', 'A conversation about the closing scene.'],
        ];
        foreach ($rows as [$id, $kind, $bn, $en, $bodyBn, $bodyEn]) {
            DB::table('adda_board_posts')->insertOrIgnore([
                'id' => $id, 'kind' => $kind, 'state' => 'published',
                'title_bn' => $bn, 'title_en' => $en, 'body_bn' => $bodyBn, 'body_en' => $bodyEn,
                'pinned' => $kind === 'announcement', 'created_at' => now(), 'updated_at' => now(),
                'event_id' => $kind === 'reading' ? $event : null,
                'group_id' => $kind === 'reading' ? $group : null,
                'options' => $kind === 'poll' ? json_encode([
                    ['bn' => 'ছোটগল্প', 'en' => 'Short fiction'],
                    ['bn' => 'প্রবন্ধ', 'en' => 'Essays'],
                    ['bn' => 'স্মৃতিকথা', 'en' => 'Memoir'],
                ], JSON_THROW_ON_ERROR) : null,
            ]);
        }
        $reading = DB::table('adda_board_posts')->where('id', 930000003)->where('kind', 'reading');
        if ($event !== null) (clone $reading)->whereNull('event_id')->update(['event_id' => $event]);
        if ($group !== null) (clone $reading)->whereNull('group_id')->update(['group_id' => $group]);
    }
}
