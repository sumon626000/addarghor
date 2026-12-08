<?php

namespace App\Health;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class HealthSnapshot
{
    public static function collect(): array
    {
        $start = hrtime(true);
        $db = self::probe(fn () => DB::select('SELECT 1'));
        $heartbeat = Cache::get('adda.health.cron');
        $recovery = Cache::get('adda.health.payment');
        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        return [
            'checked_at' => gmdate('c'),
            'database' => $db,
            'database_probe_ms' => $db === 'reachable' ? round((hrtime(true) - $start) / 1e6, 2) : null,
            'cron' => self::freshness($heartbeat),
            'cron_last_seen' => is_int($heartbeat) ? gmdate('c', $heartbeat) : null,
            'storage_free_bytes' => $free === false ? null : $free,
            'storage_total_bytes' => $total === false ? null : $total,
            'api_routes' => self::probe(fn () => app('router')->getRoutes()->match(
                \Illuminate\Http\Request::create('/api/app/version'))),
            'login_store' => self::probe(fn () => DB::table('adda_sessions')->limit(1)->pluck('public_id')),
            'firebase' => config('adda.firebase_api_key') ? 'configured' : 'not_configured',
            'group_chat_store' => self::probe(fn () => DB::table('adda_chat_messages')->limit(1)->pluck('photo_hidden_at')),
            'private_chat_store' => self::probe(fn () => DB::table('adda_direct_messages')->limit(1)->pluck('photo_hidden_at')),
            'private_media' => is_dir(storage_path('app/private')) && is_writable(storage_path('app/private')) ? 'writable' : 'unavailable',
            'r2' => config('filesystems.disks.music_private.bucket') ? 'configured' : 'not_configured',
            'payment' => config('services.uddoktapay.base_url') && config('services.uddoktapay.key') ? 'configured' : 'not_configured',
            'payment_recovery' => self::freshness($recovery),
            'push' => config('services.fcm.enabled') ? (is_readable((string) config('services.fcm.service_account_path')) ? 'configured' : 'unavailable') : 'disabled',
            'backup' => Cache::get('adda.health.backup_verified_at', 'unknown'),
            'maintenance' => RuntimeMaintenance::enabled() ? 'enabled' : 'disabled',
        ];
    }

    private static function probe(callable $action): string
    {
        try {
            $action();
            return 'reachable';
        } catch (\Throwable) {
            return 'unavailable';
        }
    }

    private static function freshness(mixed $timestamp): string
    {
        return is_int($timestamp) ? (time() - $timestamp > 180 ? 'stale' : 'recent') : 'unknown';
    }
}
