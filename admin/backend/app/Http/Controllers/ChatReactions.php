<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ChatReactions
{
    public static function forPage(string $scope, Collection $messages, int $member): Collection
    {
        return DB::table('adda_chat_reactions')->where('scope', $scope)->whereIn('message_id', $messages->pluck('id'))
            ->select('message_id', 'sticker')->selectRaw('COUNT(*) as total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) as mine', [$member])
            ->groupBy('message_id', 'sticker')->get()->groupBy('message_id');
    }

    public static function change(Request $request, string $scope, int $message, int $member)
    {
        $data = $request->validate(['sticker' => ['present', 'nullable', 'in:laugh,tea,heart,clap']]);
        $identity = ['scope' => $scope, 'message_id' => $message, 'user_id' => $member];
        if ($data['sticker'] === null) {
            DB::table('adda_chat_reactions')->where($identity)->delete();
        } else {
            DB::table('adda_chat_reactions')->upsert([$identity + ['sticker' => $data['sticker']]],
                ['scope', 'message_id', 'user_id'], ['sticker']);
        }

        return response()->json(['saved' => true])->header('Cache-Control', 'no-store');
    }
}
