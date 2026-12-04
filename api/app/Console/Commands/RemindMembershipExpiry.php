<?php

namespace App\Console\Commands;

use App\Mail\MemberPaymentNotice;
use App\Services\MemberNotices;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RemindMembershipExpiry extends Command
{
    protected $signature = 'membership:remind';

    protected $description = 'Queue notices for verified email addresses on membership expiry dates';

    public function handle(MemberNotices $notices): int
    {
        $today = Carbon::today('Asia/Dhaka');
        $days = array_unique(array_map('trim', explode(',', config('payments.expiry_reminder_days'))));
        foreach ($days as $day) {
            if (! ctype_digit($day) || (int) $day > 365) {
                continue;
            }
            $date = $today->copy()->addDays((int) $day);
            $rows = DB::table('membership_entitlements as entitlement')
                ->join('users', 'users.id', '=', 'entitlement.user_id')
                ->where('entitlement.kind', 'membership')->whereNull('entitlement.revoked_at')
                ->where('entitlement.starts_at', '<=', now())
                ->when((int) $day === 0,
                    fn ($query) => $query->whereBetween('entitlement.ends_at', [now()->subDay(), now()]),
                    fn ($query) => $query->where('entitlement.ends_at', '>=', $date->copy()->utc())
                        ->where('entitlement.ends_at', '<', $date->copy()->addDay()->utc()))
                ->where('users.account_status', 'active')
                ->whereNotExists(fn ($query) => $query->selectRaw('1')
                    ->from('membership_entitlements as renewal')->whereColumn('renewal.user_id', 'entitlement.user_id')
                    ->where('renewal.kind', 'membership')->whereNull('renewal.revoked_at')
                    ->whereColumn('renewal.starts_at', '<=', 'entitlement.ends_at')
                    ->whereColumn('renewal.ends_at', '>', 'entitlement.ends_at'))
                ->select(['entitlement.id', 'entitlement.user_id', 'users.email', 'users.email_verified_at', 'users.language'])
                ->lazyById(200, 'entitlement.id', 'id');

            foreach ($rows as $row) {
                $kind = (int) $day === 0 ? 'membership_expired' : 'membership_expiry';
                $notices->record($row->user_id, $kind, 'membership:'.$row->id.':'.(int) $day);
                if ($row->email_verified_at !== null && filter_var($row->email, FILTER_VALIDATE_EMAIL)) {
                    $this->queueNotice($row, (int) $day);
                }
            }
        }

        return self::SUCCESS;
    }

    private function queueNotice(object $row, int $daysRemaining): void
    {
        $key = ['entitlement_id' => $row->id, 'days_remaining' => $daysRemaining];
        if (! DB::table('membership_reminders')->insertOrIgnore($key + ['queued_at' => now()])) {
            return;
        }
        $locale = $row->language === 'bn' ? 'bn' : 'en';
        $subject = $daysRemaining === 0 ? 'payments.expired_subject' : 'payments.expiry_subject';
        try {
            Mail::to($row->email)->locale($locale)->queue(new MemberPaymentNotice(
                __($subject, locale: $locale),
                [__('payments.expiry_app', locale: $locale)],
            ));
        } catch (Throwable $error) {
            DB::table('membership_reminders')->where($key)->delete();
            throw $error;
        }
    }
}
