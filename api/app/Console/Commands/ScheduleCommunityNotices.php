<?php

namespace App\Console\Commands;

use App\Enums\StaffRole;
use App\Models\CommunityContent;
use App\Models\User;
use App\Services\MemberNotices;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ScheduleCommunityNotices extends Command
{
    protected $signature = 'member:schedule-notices';

    protected $description = 'Publish due announcement and adda reminders to member inboxes';

    public function handle(MemberNotices $notices): int
    {
        $announcements = CommunityContent::query()->where('kind', 'announcement')
            ->whereBetween('publish_at', [now()->subDay(), now()])
            ->where(fn ($query) => $query->whereNull('unpublish_at')->orWhere('unpublish_at', '>', now()));
        foreach ($announcements->lazyById() as $content) {
            $recipients = User::query()->where('account_status', 'active')->whereNotNull('dob')
                ->whereHas('role', fn ($roles) => $roles->where('name', StaffRole::Member->value))
                ->when($content->target_user_id !== null, fn ($users) => $users->whereKey($content->target_user_id));
            foreach ($recipients->lazyById(300, 'id') as $recipient) {
                $notices->record($recipient->id, 'announcement', 'announcement:'.$content->id, $content->id);
            }
        }

        foreach ([24, 3] as $hours) {
            $bookings = DB::table('adda_bookings as booking')->join('addas', 'addas.id', '=', 'booking.adda_id')
                ->whereNull('booking.cancelled_at')->whereNotNull('booking.user_id')->where('addas.status', 'open')
                ->whereBetween('addas.starts_at', [now()->addHours($hours - 1), now()->addHours($hours)])
                ->select(['booking.id', 'booking.user_id', 'booking.adda_id', 'addas.starts_at'])
                ->lazyById(300, 'booking.id', 'id');
            foreach ($bookings as $booking) {
                $notices->record($booking->user_id, 'adda_reminder',
                    'adda-reminder:'.$booking->id.':'.$hours.':'.$booking->starts_at, $booking->adda_id);
            }
        }

        return self::SUCCESS;
    }
}
