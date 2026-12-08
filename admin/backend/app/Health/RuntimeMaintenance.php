<?php

namespace App\Health;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class RuntimeMaintenance
{
    public const KEY = 'adda.runtime.maintenance';

    public static function enabled(): bool
    {
        if (config('adda.maintenance')) return true;
        try {
            return (bool) Cache::remember(self::KEY, 15, fn () =>
                DB::table('adda_runtime_state')->where('id', 1)->value('maintenance'));
        } catch (\Throwable) {
            return false;
        }
    }
}
