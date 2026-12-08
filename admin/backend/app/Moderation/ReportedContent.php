<?php

namespace App\Moderation;

use Illuminate\Support\Facades\DB;

final class ReportedContent
{
    public static function scope(string $scope, int $context, int $target)
    {
        return match ($scope) {
            'group' => DB::table('adda_chat_messages')->where('group_id', $context)->where('id', $target),
            'direct' => DB::table('adda_direct_messages')->where('thread_id', $context)->where('id', $target)
                ->when((int) config('adda.direct_chat_retention_days') <= 0, fn ($q) => $q->whereRaw('1 = 0'))
                ->where('created_at', '>=', now()->subDays(max(1, (int) config('adda.direct_chat_retention_days')))),
            'community' => DB::table('adda_board_posts')->where('id', $target)->where('state', '<>', 'private'),
            default => null,
        };
    }

    public static function muted(string $scope, int $context, int $uid): bool
    {
        return self::muteUntil($scope, $context, $uid) !== null;
    }

    public static function muteUntil(string $scope, int $context, int $uid): ?int
    {
        $until = DB::table('adda_chat_sanctions')->where(['scope' => $scope, 'context_id' => $context, 'user_id' => $uid])
            ->where('muted_until', '>', time())->value('muted_until');
        return $until === null ? null : (int) $until;
    }
}
