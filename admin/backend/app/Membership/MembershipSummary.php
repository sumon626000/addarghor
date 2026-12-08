<?php

namespace App\Membership;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class MembershipSummary
{
    public static function forMember(int $member, int $now): Collection
    {
        $used = DB::table('adda_bookings')
            ->whereColumn('entitlement_id', 'adda_entitlements.id')
            ->where('user_id', $member)
            ->whereIn('state', ['confirmed', 'checked_in'])
            ->selectRaw('COUNT(*)');

        $rows = DB::table('adda_entitlements')
            ->where('user_id', $member)
            ->orderByDesc('ends_at')->limit(50)
            ->select(['package_version', 'starts_at', 'ends_at', 'cancelled', 'total_bookings', 'monthly_limit'])
            ->selectSub($used, 'used_total')
            ->selectSub((clone $used)->where('month_key', Entitlement::monthKey($now)), 'used_month')
            ->get();

        $versionIds = $rows->pluck('package_version')
            ->filter(fn ($version) => ctype_digit((string) $version))->unique()->values();
        $packages = DB::table('adda_package_versions')->whereIn('id', $versionIds)
            ->get(['id', 'title_bn', 'title_en'])->keyBy('id');

        return $rows->map(function ($row) use ($now, $packages) {
            $package = $packages->get($row->package_version);
            $row->title_bn = $package?->title_bn;
            $row->title_en = $package?->title_en;
            $row->status = match (true) {
                (bool) $row->cancelled => 'cancelled',
                $now >= $row->ends_at => 'expired',
                $now < $row->starts_at => 'upcoming',
                default => 'active',
            };
            $row->remaining_total = max(0, $row->total_bookings - $row->used_total);
            $row->remaining_month = min($row->remaining_total, max(0, $row->monthly_limit - $row->used_month));
            unset($row->used_total, $row->used_month);

            return $row;
        });
    }
}
