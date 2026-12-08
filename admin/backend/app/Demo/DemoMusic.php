<?php

namespace App\Demo;

use Illuminate\Support\Facades\DB;

final class DemoMusic
{
    public static function enabled(): bool
    {
        return config('demo.enabled') && app()->environment('local', 'testing', 'staging');
    }

    public static function path(string $key): ?string
    {
        return $key === 'demo/tea-time.wav' ? database_path('fixtures/music/tea-time.wav') : null;
    }

    public static function seed(): void
    {
        abort_unless(self::enabled(), 403);
        DB::table('music_tracks')->updateOrInsert(['object_key' => 'demo/tea-time.wav'], [
            'title' => 'চায়ের বিরতি · Tea Break', 'artist' => 'Adda Demo',
            'license_reference' => 'Original synthesized demo melody',
            'license_until' => now()->addYear()->timestamp, 'published' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
