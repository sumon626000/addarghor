<?php

namespace App\Filament\Pages;

use App\Filament\Resources\MemberResource;
use Carbon\CarbonImmutable;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\DB;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.dashboard';

    public static function getNavigationLabel(): string
    {
        return __('admin.dashboard');
    }

    public function getTitle(): string
    {
        return __('admin.dashboard');
    }

    protected function getViewData(): array
    {
        $now = CarbonImmutable::now('Asia/Dhaka');
        $timestamp = $now->timestamp;
        $events = DB::table('adda_events as event')
            ->where('event.state', 'published')
            ->where('event.starts_at', '>', $timestamp);

        $upcoming = (clone $events)
            ->select('event.title_bn', 'event.title_en', 'event.starts_at', 'event.capacity')
            ->selectSub(
                DB::table('adda_bookings')
                    ->whereColumn('event_id', 'event.id')
                    ->whereIn('state', ['confirmed', 'checked_in'])
                    ->selectRaw('COUNT(*)'),
                'occupied',
            )
            ->orderBy('event.starts_at')
            ->orderBy('event.id')
            ->limit(4)
            ->get();

        return [
            'date' => $now->locale(app()->getLocale())->translatedFormat('l, j F'),
            'upcoming' => $upcoming,
            'metrics' => [
                ['label' => __('admin.registered_accounts'), 'value' => DB::table('adda_users')->count(), 'icon' => 'heroicon-o-users', 'url' => MemberResource::getUrl()],
                ['label' => __('admin.active_memberships'), 'value' => DB::table('adda_entitlements')->where('cancelled', false)->where('starts_at', '<=', $timestamp)->where('ends_at', '>', $timestamp)->distinct()->count('user_id'), 'icon' => 'heroicon-o-identification', 'url' => url('/owner/memberships')],
                ['label' => __('admin.upcoming_events'), 'value' => $events->count(), 'icon' => 'heroicon-o-calendar-days', 'url' => url('/owner/operations')],
                ['label' => __('admin.pending_reviews'), 'value' => DB::table('adda_membership_orders')->where('state', 'manual_review')->count(), 'icon' => 'heroicon-o-banknotes', 'url' => url('/owner/payments')],
            ],
        ];
    }
}
