<?php

namespace App\Http\Controllers;

use App\Security\SessionPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class DemoGuestController
{
    public function __invoke(Request $request)
    {
        abort_unless(
            app()->environment('local')
            && config('demo.enabled')
            && config('demo.guest_accounts')
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), ['127.0.0.1', 'localhost', '[::1]'], true)
            && config('database.default') === 'mysql'
            && str_ends_with(DB::connection()->getDatabaseName(), '_demo')
            && !config('adda.membership_checkout_enabled'),
            404,
        );

        $data = $request->validate(['device_key' => ['required', 'regex:/\A[a-f0-9]{64}\z/']]);
        $digest = hash('sha256', $data['device_key']);
        $uid = 'demo-guest-'.$digest;
        $now = time();
        $ttl = 604800;

        return DB::transaction(function () use ($uid, $now, $ttl) {
            $created = DB::table('adda_users')->insertOrIgnore([
                'firebase_uid' => $uid,
                'phone' => null,
                'nickname' => 'Demo Guest',
                'account_state' => 'active',
                'verified' => true,
            ]);
            $member = DB::table('adda_users')->where('firebase_uid', $uid)->lockForUpdate()->first();
            abort_unless($member && SessionPolicy::allows($member->account_state, (bool) $member->verified, false, $now + 1, $now), 403);

            $package = DB::table('adda_package_versions')->where('id', 900000004)->where('published', true)->first();
            $entitlementKey = ['user_id' => $member->id, 'order_id' => 'guest-'.hash('sha256', (string) $member->id)];
            $entitlementKey['order_id'] = substr($entitlementKey['order_id'], 0, 64);
            if ($package) {
                DB::table('adda_entitlements')->insertOrIgnore($entitlementKey + [
                    'package_version' => (string) $package->id, 'price_minor' => 0,
                    'total_bookings' => $package->total_bookings, 'monthly_limit' => $package->monthly_limit,
                    'starts_at' => $now, 'ends_at' => $now + 30 * 86400, 'cancelled' => false,
                ]);
            }
            if ($created && config('adda.group_chat_enabled') &&
                DB::table('adda_chat_groups')->where('id', 920010001)->where('enabled', true)->exists()) {
                DB::table('adda_chat_members')->insertOrIgnore(['group_id' => 920010001, 'user_id' => $member->id]);
            }

            DB::table('adda_sessions')->where('user_id', $member->id)->update(['revoked' => true]);
            $token = SessionPolicy::issueToken();
            DB::table('adda_sessions')->insert([
                'token_digest' => SessionPolicy::tokenDigest($token), 'user_id' => $member->id,
                'expires_at' => $now + $ttl, 'revoked' => false,
            ]);

            return response()->json(['token' => $token, 'expires_in' => $ttl])
                ->header('Cache-Control', 'no-store');
        }, 3);
    }
}
