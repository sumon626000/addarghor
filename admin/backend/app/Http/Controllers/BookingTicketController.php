<?php

namespace App\Http\Controllers;

use App\Admin\SensitiveAction;
use App\Booking\BookingPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class BookingTicketController
{
    public function show(Request $request, int $booking)
    {
        return DB::transaction(function () use ($request, $booking) {
            [$row, $event] = $this->lockedBooking($booking, (int) $request->attributes->get('adda_user_id'));
            abort_unless($event, 404);
            $ticket = null;
            $expires = (int) $event->starts_at + 7200;
            if ($row->state === 'confirmed' && $event->state === 'published' && time() < $expires) {
                $record = DB::table('adda_booking_tickets')->where('booking_id', $booking)->first();
                if ($record && (int) $record->booking_created_at === (int) $row->created_at &&
                    (int) $record->expires_at === $expires && $record->used_at === null) {
                    $ticket = Crypt::decryptString($record->encrypted_token);
                } else {
                    $ticket = BookingPolicy::token();
                    DB::table('adda_booking_tickets')->updateOrInsert(['booking_id' => $booking], [
                        'token_digest' => BookingPolicy::tokenHash($ticket),
                        'encrypted_token' => Crypt::encryptString($ticket),
                        'booking_created_at' => $row->created_at, 'expires_at' => $expires, 'used_at' => null,
                    ]);
                }
            }

            $reminder = DB::table('adda_notifications')
                ->where(['user_id' => $row->user_id, 'dedup_key' => 'booking-reminder:'.$booking])
                ->whereNull('read_at')->exists();
            return response()->json([
                'reminder' => $reminder,
                'can_remind' => $row->state === 'confirmed' && $event->state === 'published' && $event->starts_at > time(),
                'id' => $booking, 'state' => $row->state, 'event' => $event, 'qr_token' => $ticket,
                'can_cancel' => config('adda.booking_member_cancel') && $row->state === 'confirmed' && time() < $event->starts_at,
            ])->header('Cache-Control', 'no-store');
        }, 3);
    }

    public function remind(Request $request, int $booking)
    {
        $enabled = $request->validate(['enabled' => 'required|boolean'])['enabled'];
        return DB::transaction(function () use ($request, $booking, $enabled) {
            [$row, $event] = $this->lockedBooking($booking, (int) $request->attributes->get('adda_user_id'));
            $key = ['user_id' => $row->user_id, 'dedup_key' => 'booking-reminder:'.$booking];
            if (!$enabled) {
                DB::table('adda_notifications')->where($key)->whereNull('read_at')->delete();
                return response()->json(['reminder' => false]);
            }
            abort_unless($row->state === 'confirmed' && $event && $event->state === 'published' && $event->starts_at > time(), 409);
            $at = now()->setTimestamp(max(time(), $event->starts_at - 1800));
            DB::table('adda_notifications')->updateOrInsert($key, [
                'available_at' => $at, 'read_at' => null, 'pushed_at' => null, 'push_attempts' => 0,
                'title_bn' => 'বুকিং রিমাইন্ডার', 'title_en' => 'Booking reminder',
                'body_bn' => $event->title_bn, 'body_en' => $event->title_en,
            ] + \App\Notifications\InboxAlerts::fields('booking', $booking, $at));
            return response()->json(['reminder' => true]);
        }, 3);
    }

    public function cancel(Request $request, int $booking)
    {
        abort_unless(config('adda.booking_member_cancel'), 403);
        return DB::transaction(function () use ($request, $booking) {
            [$row, $event] = $this->lockedBooking($booking, (int) $request->attributes->get('adda_user_id'));
            if ($row->state !== 'cancelled') {
                abort_unless($row->state === 'confirmed' && $event && time() < $event->starts_at, 409);
                DB::table('adda_bookings')->where('id', $booking)->update(['state' => 'cancelled']);
                DB::table('adda_booking_tickets')->where('booking_id', $booking)->delete();
                DB::table('adda_notifications')->where('dedup_key', 'booking-reminder:'.$booking)->whereNull('read_at')->delete();
            }
            return response()->json(['state' => 'cancelled']);
        }, 3);
    }

    public function checkIn(Request $request)
    {
        abort_unless(config('adda.admin_enabled') && $request->user()?->enabled && $request->user()?->role === 'owner', 403);
        $token = $request->input('ticket_token');
        $request->request->remove('ticket_token');
        abort_unless(is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token), 422);
        $data = $request->validate([
            'event_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        SensitiveAction::verify($request->user(), $data['password']);
        $hash = BookingPolicy::tokenHash($token);

        DB::transaction(function () use ($request, $data, $hash) {
            $initial = DB::table('adda_booking_tickets')->where('token_digest', $hash)->first(['booking_id']);
            abort_unless($initial, 404);
            [$row, $event] = $this->lockedBooking((int) $initial->booking_id);
            $ticket = DB::table('adda_booking_tickets')->where('token_digest', $hash)->lockForUpdate()->first();
            abort_unless($ticket && $event && $event->state === 'published' &&
                (int) $ticket->booking_created_at === (int) $row->created_at &&
                (int) $ticket->expires_at === (int) $event->starts_at + 7200 &&
                time() >= (int) $event->starts_at - 7200, 409);
            abort_unless(BookingPolicy::checkIn(true, (string) $data['event_id'], (string) $row->event_id,
                $row->state, (int) $ticket->expires_at, time(), $ticket->used_at !== null) === 'check_in_under_lock', 409);

            DB::table('adda_booking_tickets')->where('booking_id', $row->id)->update(['used_at' => now()]);
            DB::table('adda_bookings')->where('id', $row->id)->update(['state' => 'checked_in']);
            DB::table('admin_action_log')->insert([
                'admin_id' => $request->user()->id, 'member_id' => $row->user_id,
                'action' => 'booking.check_in', 'reason' => $data['reason'],
                'before' => json_encode(['state' => $row->state], JSON_THROW_ON_ERROR),
                'after' => json_encode(['state' => 'checked_in', 'booking_id' => $row->id], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }, 3);

        return back()->with('status', app()->isLocale('bn') ? 'চেক-ইন সম্পন্ন হয়েছে।' : 'Check-in completed.');
    }

    private function lockedBooking(int $booking, ?int $member = null): array
    {
        $query = DB::table('adda_bookings')->where('id', $booking)
            ->when($member !== null, fn ($builder) => $builder->where('user_id', $member));
        $initial = (clone $query)->first(['event_id', 'user_id']);
        abort_unless($initial, 404);
        DB::table('adda_users')->where('id', $initial->user_id)->lockForUpdate()->first();
        $event = DB::table('adda_events')->where('id', $initial->event_id)->lockForUpdate()
            ->first(['id', 'title_bn', 'title_en', 'starts_at', 'state']);
        $row = $query->lockForUpdate()->first();
        abort_unless($row, 404);
        return [$row, $event];
    }
}
