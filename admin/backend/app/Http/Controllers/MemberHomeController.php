<?php

namespace App\Http\Controllers;

use App\Demo\DemoMusic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MemberHomeController
{
    private const INTERESTS = ['books', 'music', 'events', 'groups', 'community'];

    public function show(Request $request)
    {
        $locale = $request->validate(['locale' => 'sometimes|in:bn,en'])['locale'] ?? 'bn';
        $uid = (int) $request->attributes->get('adda_user_id');
        $settings = DB::table('adda_onboarding')->where('user_id', $uid)->first();
        $interests = $settings ? json_decode($settings->interests, true, flags: JSON_THROW_ON_ERROR) : [];
        $recommendations = [];
        $now = time();
        $paid = (in_array('music', $interests, true) || in_array('groups', $interests, true)) &&
            DB::table('adda_users as u')->join('adda_entitlements as e', 'u.id', '=', 'e.user_id')
                ->where('u.id', $uid)->where('u.account_state', 'active')
                ->where('e.cancelled', false)->where('e.starts_at', '<=', $now)->where('e.ends_at', '>', $now)->exists();

        foreach ($interests as $interest) {
            $rows = match ($interest) {
                'books' => config('adda.library_enabled') ? $this->books($locale, $now) : [],
                'events' => $this->events($locale, $now),
                'groups' => $paid && config('adda.group_chat_enabled') ? $this->groups($uid, $locale) : [],
                'music' => $paid && config('adda.music_enabled') && !config('adda.adda_mode')
                    && \App\Mode\ModeState::active($uid) === null ? $this->music($now) : [],
                'community' => config('adda.community_board_enabled') ? $this->community($locale) : [],
                default => [],
            };
            if (count($rows)) {
                $recommendations[] = ['kind' => $interest, 'items' => $rows];
            }
        }

        return response()->json([
            'interests' => $interests,
            'prompt' => $settings !== null && $settings->completed_at === null,
            'recommendations' => $recommendations,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request)
    {
        $input = $request->validate([
            'interests' => 'present|array|list|max:5',
            'interests.*' => 'string|distinct|in:'.implode(',', self::INTERESTS),
        ]);
        $uid = (int) $request->attributes->get('adda_user_id');
        DB::table('adda_onboarding')->upsert([[
            'user_id' => $uid,
            'interests' => json_encode($input['interests'], JSON_THROW_ON_ERROR),
            'completed_at' => now(),
        ]], ['user_id'], ['interests', 'completed_at']);

        return $this->show($request);
    }

    private function books(string $locale, int $now)
    {
        return DB::table('library_books')->where('published', true)->where('license_until', '>', $now)
            ->orderByDesc('featured')->orderBy('title')->orderBy('id')->limit(3)
            ->get(['id', 'title', 'title_bn', 'author as subtitle'])
            ->map(function ($row) use ($locale) {
                if ($locale === 'bn' && $row->title_bn) $row->title = $row->title_bn;
                unset($row->title_bn);
                return $row;
            });
    }

    private function events(string $locale, int $now)
    {
        return DB::table('adda_events')->where('state', 'published')->where('starts_at', '>', $now)
            ->orderBy('starts_at')->orderBy('id')->limit(3)->get(['id', "title_$locale as title", 'starts_at']);
    }

    private function groups(int $uid, string $locale)
    {
        return DB::table('adda_chat_groups as g')->join('adda_chat_members as gm', 'gm.group_id', '=', 'g.id')
            ->where('gm.user_id', $uid)->where('g.enabled', true)->orderBy('g.id')->limit(3)
            ->get(['g.id', "g.name_$locale as title"]);
    }

    private function music(int $now)
    {
        return DB::table('music_tracks')->where('published', true)->where('license_until', '>', $now)
            ->when(!DemoMusic::enabled(), fn ($q) => $q->where('object_key', 'not like', 'demo/%'))
            ->orderBy('title')->orderBy('id')->limit(3)->get(['id', 'title', 'artist as subtitle']);
    }

    private function community(string $locale)
    {
        return DB::table('adda_board_posts')->where('state', 'published')->where('kind', '<>', 'deed')
            ->orderByDesc('pinned')->orderByDesc('id')->limit(3)->get(['id', "title_$locale as title"]);
    }
}
