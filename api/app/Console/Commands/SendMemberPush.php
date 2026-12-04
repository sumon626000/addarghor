<?php

namespace App\Console\Commands;

use App\Models\CommunityContent;
use App\Services\AddaMode;
use App\Services\FirebasePush;
use App\Services\FullFeatures;
use App\Services\MemberNotices;
use App\Services\PublicConfiguration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendMemberPush extends Command
{
    protected $signature = 'member:send-push';

    protected $description = 'Deliver recent notices to devices with active member sessions';

    public function handle(FirebasePush $push, MemberNotices $notices): int
    {
        if (! $push->enabled()) {
            return self::SUCCESS;
        }

        $pending = DB::table('member_notices')->whereNull('push_done_at');
        (clone $pending)->where('created_at', '<', now()->subDay())->update(['push_done_at' => now()]);
        $failed = false;
        $templates = app(PublicConfiguration::class)->formData()['notice_templates'] ?? [];
        $ready = $pending->where(fn ($query) => $query->whereNull('push_retry_at')->orWhere('push_retry_at', '<=', now()));
        foreach ($ready->orderBy('id')->limit(10)->get() as $row) {
            try {
                $settings = $notices->settings($row->user_id);
                if (app(AddaMode::class)->forMember($row->user_id) !== null) {
                    DB::table('member_notices')->where('id', $row->id)->update(['push_retry_at' => now()->addMinutes(10)]);

                    continue;
                }
                if (isset(MemberNotices::OPTIONAL[$notices->category($row->kind)]) && $notices->duringQuietHours($settings)) {
                    DB::table('member_notices')->where('id', $row->id)->update(['push_retry_at' => now()->addMinutes(15)]);

                    continue;
                }
                $this->deliver($row, $push, $notices, $settings, $templates);
                DB::table('member_notices')->where('id', $row->id)->update(['push_done_at' => now()]);
            } catch (Throwable $error) {
                $failed = true;
                DB::table('member_notices')->where('id', $row->id)->update(['push_retry_at' => now()->addMinutes(5)]);
                // Do not include tokens, credentials or HTTP bodies in scheduler output.
                $this->error('Push delivery will be retried for notice '.$row->id.'.');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function deliver(object $notice, FirebasePush $push, MemberNotices $notices, array $settings, array $templates): void
    {
        $category = $notices->category($notice->kind);
        if ($category === 'promos' && ! app(FullFeatures::class)->enabled('promo_notifications')) {
            return;
        }
        if (! ($settings[$category] ?? true) || $notice->read_at !== null) {
            return;
        }
        if ($notice->kind === 'announcement' && ! CommunityContent::query()->visibleTo($notice->user_id)
            ->whereKey($notice->reference)->where('kind', 'announcement')->exists()) {
            return;
        }
        if ($notice->kind === 'group_mention' && ! DB::table('discussion_members')
            ->join('discussion_groups', 'discussion_groups.id', '=', 'discussion_members.group_id')
            ->where('discussion_members.group_id', $notice->reference)->where('discussion_members.user_id', $notice->user_id)
            ->where('discussion_members.status', 'approved')->where('discussion_members.notifications_muted', false)
            ->where('discussion_groups.published', true)->exists()) {
            return;
        }
        $tokens = DB::table('member_push_tokens as tokens')->join('member_sessions as sessions', 'sessions.id', '=', 'tokens.session_id')
            ->join('users', 'users.id', '=', 'sessions.user_id')->where('users.id', $notice->user_id)
            ->where('sessions.refresh_expires_at', '>', now())->where('users.account_status', 'active')
            ->get(['tokens.session_id', 'tokens.token_hash', 'tokens.encrypted_token', 'users.language']);
        foreach ($tokens as $device) {
            $deliveryKey = 'push-sent:'.$notice->id.':'.$device->token_hash;
            if (Cache::has($deliveryKey)) {
                continue;
            }
            $locale = $device->language === 'bn' ? 'bn' : 'en';
            if (! $push->send(Crypt::decryptString($device->encrypted_token), $notice->id,
                __('notices.app', locale: $locale),
                $notices->title($settings['hide_preview'] ? 'private_preview' : $notice->kind, $locale, $templates), 'addar_'.$category)) {
                DB::table('member_push_tokens')->where('session_id', $device->session_id)->where('token_hash', $device->token_hash)->delete();
            }
            Cache::put($deliveryKey, true, now()->addDay());
        }
    }
}
