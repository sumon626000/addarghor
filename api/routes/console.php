<?php

use App\Jobs\DeliverMemberPush;
use App\Services\FirebasePush;
use App\Services\PublicConfiguration;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('payment:recheck')->everyFiveMinutes()->withoutOverlapping(10)
    ->when(fn () => app(PublicConfiguration::class)->formData()['automation']['payment_recheck'] ?? true);
Schedule::command('membership:remind')->hourly()->withoutOverlapping()
    ->when(fn () => app(PublicConfiguration::class)->formData()['automation']['membership_reminders'] ?? true);
Schedule::command('member:schedule-notices')->everyFiveMinutes()->withoutOverlapping()
    ->when(fn () => app(PublicConfiguration::class)->formData()['automation']['community_notices'] ?? true);
Schedule::command('chat:retain')->dailyAt('04:15')->timezone('Asia/Dhaka')->withoutOverlapping()
    ->when(fn () => app(PublicConfiguration::class)->formData()['automation']['chat_retention'] ?? true);
Schedule::job(new DeliverMemberPush)->everyMinute()->when(fn () => app(FirebasePush::class)->enabled());
Schedule::command('ops:run queued')->everyMinute()->withoutOverlapping(25);
Schedule::command('full:promotions')->dailyAt('10:00')->timezone('Asia/Dhaka')->withoutOverlapping();
Schedule::command('ops:run cleanup')->dailyAt('04:30')->timezone('Asia/Dhaka')->withoutOverlapping()
    ->when(fn () => app(PublicConfiguration::class)->formData()['automation']['cleanup'] ?? true);
Schedule::command('ops:run backup')->dailyAt('03:30')->timezone('Asia/Dhaka')->withoutOverlapping(25)
    ->when(fn () => app(PublicConfiguration::class)->formData()['automation']['backup'] ?? false);
Schedule::command('ops:run weekly')->weeklyOn(1, '08:00')->timezone('Asia/Dhaka')->withoutOverlapping()
    ->when(fn () => app(PublicConfiguration::class)->formData()['automation']['reports'] ?? false);
Schedule::command('ops:run monthly')->monthlyOn(1, '08:15')->timezone('Asia/Dhaka')->withoutOverlapping()
    ->when(fn () => app(PublicConfiguration::class)->formData()['automation']['reports'] ?? false);
