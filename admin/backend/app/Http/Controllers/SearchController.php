<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class SearchController
{
    public function discover(Request $request)
    {
        [$term, $locale] = $this->filters($request);
        $events = DB::table('adda_events')->where('state', 'published')->where('starts_at', '>', time())
            ->where(fn ($q) => $q->where('title_bn', 'like', $term)->orWhere('title_en', 'like', $term))
            ->orderBy('starts_at')->limit(15)->get(['id', "title_$locale as title", 'starts_at']);
        $faq = DB::table('adda_faq')->where('published', true)
            ->where(fn ($q) => $q->where("question_$locale", 'like', $term)->orWhere("answer_$locale", 'like', $term))
            ->orderBy('sort_order')->orderBy('id')->limit(15)->get(['id', "question_$locale as title", "answer_$locale as body"]);

        return response()->json(compact('events', 'faq'))->header('Cache-Control', 'no-store');
    }

    public function conversations(Request $request)
    {
        [$term, $locale] = $this->filters($request);
        $member = (int) $request->attributes->get('adda_user_id');
        $now = time();
        $active = DB::table('adda_users as u')->join('adda_entitlements as e', 'e.user_id', '=', 'u.id')
            ->where('u.id', $member)->where('u.verified', true)->where('u.account_state', 'active')
            ->where('e.cancelled', false)->where('e.starts_at', '<=', $now)->where('e.ends_at', '>', $now)->exists();
        $groups = $groupMessages = $directMessages = [];
        if ($active && config('adda.group_chat_enabled')) {
            $visible = DB::table('adda_chat_groups as g')->join('adda_chat_members as gm', 'gm.group_id', '=', 'g.id')
                ->where('gm.user_id', $member)->where('g.enabled', true);
            $groups = (clone $visible)->where(fn ($q) => $q->where('g.name_bn', 'like', $term)->orWhere('g.name_en', 'like', $term))
                ->orderBy('g.id')->limit(15)->get(['g.id', "g.name_$locale as title"]);
            $groupMessages = $visible->join('adda_chat_messages as m', 'm.group_id', '=', 'g.id')
                ->whereNull('m.hidden_at')->where('m.body', 'like', $term)->orderByDesc('m.id')->limit(20)
                ->get(['m.id', 'g.id as conversation_id', "g.name_$locale as title", 'm.body']);
        }
        $retention = (int) config('adda.direct_chat_retention_days');
        if ($active && config('adda.direct_chat_enabled') && $retention > 0) {
            $directMessages = DB::table('adda_direct_threads as t')
                ->join('adda_direct_messages as m', 'm.thread_id', '=', 't.id')
                ->join('adda_users as peer', function ($join) use ($member) {
                    $join->whereRaw('peer.id = CASE WHEN t.first_id = ? THEN t.second_id ELSE t.first_id END', [$member]);
                })
                ->where(fn ($q) => $q->where('t.first_id', $member)->orWhere('t.second_id', $member))
                ->where('t.state', 'accepted')->where('peer.verified', true)->where('peer.account_state', 'active')
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('adda_entitlements as e')
                    ->whereColumn('e.user_id', 'peer.id')->where('e.cancelled', false)
                    ->where('e.starts_at', '<=', $now)->where('e.ends_at', '>', $now))
                ->where('m.created_at', '>=', now()->subDays($retention))->whereNull('m.hidden_at')->where('m.body', 'like', $term)
                ->orderByDesc('m.id')->limit(20)->get(['m.id', 't.id as conversation_id', 'peer.nickname as title', 'm.body']);
        }
        return response()->json(['groups' => $groups, 'group_messages' => $groupMessages, 'direct_messages' => $directMessages])
            ->header('Cache-Control', 'private, no-store');
    }

    private function filters(Request $request): array
    {
        $input = $request->validate(['q' => 'required|string|min:2|max:100', 'locale' => 'sometimes|in:bn,en']);
        return ['%'.addcslashes(trim($input['q']), '\\%_').'%', $input['locale'] ?? 'bn'];
    }
}
