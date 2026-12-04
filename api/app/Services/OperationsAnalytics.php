<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OperationsAnalytics
{
    public function recordActivity(int $member): void
    {
        $day = now('Asia/Dhaka')->toDateString();
        $hash = $this->hash($member);
        Cache::remember('activity:'.$day.':'.$hash, now()->addDay(), function () use ($day, $hash): bool {
            DB::table('member_activity_days')->insertOrIgnore(['day' => $day, 'member_hash' => $hash]);

            return true;
        });
    }

    public function erase(int $member): void
    {
        DB::table('member_activity_days')->where('member_hash', $this->hash($member))->delete();
    }

    private function hash(int $member): string
    {
        return hash_hmac('sha256', 'analytics:'.$member, config('app.key'));
    }

    public function summary(int $days): array
    {
        $start = Carbon::today('Asia/Dhaka')->subDays($days - 1)->utc();
        $end = Carbon::tomorrow('Asia/Dhaka')->utc();
        $previous = $start->copy()->subDays($days);
        $active = $this->sessions($start, $end);
        $cohort = $this->sessions($previous, $start)->distinct()->count('member_hash');
        $returning = (clone $active)->whereIn('member_hash', $this->sessions($previous, $start)->select('member_hash'))->distinct()->count('member_hash');
        $paid = DB::table('payments')->whereBetween('verified_at', [$start, $end]);
        $tracks = DB::table('app_install_versions')
            ->where('seen_at', '>=', $start)->selectRaw('channel, version_code, count(*) as installs')
            ->groupBy('channel', 'version_code')->havingRaw('count(*) >= 5')->orderBy('channel')->orderByDesc('version_code')->limit(30)->get();

        return [
            'window' => $days,
            'metrics' => [
                'new_members' => $this->display(DB::table('users')->whereNotNull('consented_at')->whereBetween('created_at', [$start, $end])->count()),
                'active_members' => $this->display($active->distinct()->count('member_hash')),
                'bookings' => $this->display(DB::table('adda_bookings')->whereBetween('created_at', [$start, $end])->whereNull('cancelled_at')->count()),
                'attendance' => $this->display(DB::table('adda_attendance')->whereBetween('checked_at', [$start, $end])->count()),
                'paid_orders' => $this->display((clone $paid)->count()),
                'returning' => $this->display($returning),
                'retention' => $cohort >= 5 && $returning >= 5 ? round($returning * 100 / $cohort, 1).'%' : null,
            ],
            'versions' => $tracks,
        ];
    }

    private function sessions(Carbon $start, Carbon $end): Builder
    {
        return DB::table('member_activity_days')->where('day', '>=', $start->copy()->timezone('Asia/Dhaka')->toDateString())
            ->where('day', '<', $end->copy()->timezone('Asia/Dhaka')->toDateString());
    }

    private function display(int $count): ?int
    {
        return $count === 0 || $count >= 5 ? $count : null;
    }
}
