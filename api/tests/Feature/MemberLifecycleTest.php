<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\LocalSmsProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MemberLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '+8801900004711';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_phone_login_profile_refresh_export_and_deletion(): void
    {
        $device = (string) Str::uuid();
        $session = $this->login($device, '01900004711');
        $this->assertFalse($session['account']['profile_complete']);
        $this->assertDatabaseMissing('member_sessions', ['access_hash' => $session['access_token']]);

        $access = ['Authorization' => 'Bearer '.$session['access_token']];
        $profile = ['nickname' => 'adda_test', 'name' => 'Test Member', 'dob' => '1990-01-01', 'locale' => 'bn', 'consent' => true];
        $this->postJson('/api/v1/auth/profile', array_replace($profile, ['dob' => now()->subYears(10)->toDateString()]), $access)
            ->assertForbidden()->assertJsonPath('error.code', 'UNDER_AGE');
        $this->postJson('/api/v1/auth/profile', $profile, $access)
            ->assertOk()->assertJsonPath('data.profile_complete', true);
        $this->getJson('/api/v1/me', $access)->assertJsonMissingPath('data.phone');
        $this->getJson('/api/v1/me/export', $access)->assertJsonPath('data.account.phone', self::PHONE);

        DB::table('member_sessions')->where('access_hash', hash('sha256', $session['access_token']))
            ->update(['access_expires_at' => now()->subSecond()]);
        $this->getJson('/api/v1/me', $access)->assertUnauthorized();

        $rotated = $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $session['refresh_token']])
            ->assertOk()->json('data');
        $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $session['refresh_token']])->assertUnauthorized();
        $this->getJson('/api/v1/me', $access)->assertUnauthorized();
        $newAccess = ['Authorization' => 'Bearer '.$rotated['access_token']];
        $this->getJson('/api/v1/me', $newAccess)->assertOk();
        $this->deleteJson('/api/v1/me', ['confirmation' => 'no'], $newAccess)->assertUnprocessable();
        $this->deleteJson('/api/v1/me', ['confirmation' => 'DELETE'], $newAccess)->assertOk();
        $this->assertDatabaseMissing('users', ['phone' => self::PHONE]);
        $this->assertDatabaseCount('member_sessions', 0);
    }

    public function test_otp_cooldown_device_binding_lockout_and_profile_flag(): void
    {
        $device = (string) Str::uuid();
        $payload = ['phone' => self::PHONE, 'device_id' => $device, 'locale' => 'en'];
        $challenge = $this->postJson('/api/v1/auth/otp/request', $payload)->assertOk()->json('data.challenge_id');
        $this->postJson('/api/v1/auth/otp/request', $payload)->assertTooManyRequests();
        $valid = Cache::get(LocalSmsProvider::key(self::PHONE));
        $this->assertNotSame($valid, DB::table('otp_codes')->where('id', $challenge)->value('digest'));
        $verify = ['challenge_id' => $challenge, 'locale' => 'en', 'device_id' => $device, 'code' => $valid];
        $this->postJson('/api/v1/auth/otp/verify', array_replace($verify, ['device_id' => (string) Str::uuid()]))
            ->assertUnprocessable()->assertJsonPath('error.code', 'OTP_EXPIRED');
        $wrong = array_replace($verify, ['code' => $valid === '000000' ? '111111' : '000000']);
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->postJson('/api/v1/auth/otp/verify', $wrong)->assertUnprocessable()->assertJsonPath('error.code', 'OTP_INVALID');
        }
        $this->postJson('/api/v1/auth/otp/verify', $wrong)->assertTooManyRequests()->assertJsonPath('error.code', 'OTP_LOCKED');
        $this->postJson('/api/v1/auth/otp/verify', $verify)->assertTooManyRequests();
        $this->assertDatabaseCount('member_sessions', 0);

        $settings = AppSetting::query()->findOrFail(1);
        $settings->data = ['launch_profile' => 'FULL'];
        $settings->save();
        $this->postJson('/api/v1/auth/otp/request', $payload)->assertForbidden();
    }

    public function test_single_device_logout_and_multiple_device_idor_boundaries(): void
    {
        $first = $this->login((string) Str::uuid());
        $this->travel(61)->seconds();
        $second = $this->login((string) Str::uuid());
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$first['access_token']])->assertUnauthorized();
        $secondAccess = ['Authorization' => 'Bearer '.$second['access_token']];
        $this->getJson('/api/v1/auth/devices', $secondAccess)->assertForbidden();

        $settings = AppSetting::query()->findOrFail(1);
        $settings->data = ['flag_overrides' => ['single_device' => false, 'membership_required' => false]];
        $settings->save();
        $this->travel(61)->seconds();
        $third = $this->login((string) Str::uuid());
        $thirdAccess = ['Authorization' => 'Bearer '.$third['access_token']];
        $foreign = $this->login((string) Str::uuid(), '+8801900004712');
        $foreignId = DB::table('member_sessions')->where('access_hash', hash('sha256', $foreign['access_token']))->value('id');
        $this->deleteJson('/api/v1/auth/devices/'.$foreignId, [], $thirdAccess)->assertNotFound();

        $devices = $this->getJson('/api/v1/auth/devices', $thirdAccess)->assertOk()->assertJsonCount(2, 'data.devices')->json('data.devices');
        $other = collect($devices)->firstWhere('current', false);
        $this->deleteJson('/api/v1/auth/devices/'.$other['id'], [], $thirdAccess)->assertOk();
        $this->getJson('/api/v1/me', $secondAccess)->assertUnauthorized();

        User::query()->where('phone', self::PHONE)->update(['account_status' => 'suspended', 'account_reason' => 'Review']);
        $this->getJson('/api/v1/me', $thirdAccess)->assertJsonPath('data.status', 'suspended')->assertJsonPath('data.reason', 'Review');
        $this->postJson('/api/v1/auth/logout', [], $thirdAccess)->assertOk();
        $this->getJson('/api/v1/me', $thirdAccess)->assertUnauthorized();
    }

    private function login(string $device, string $phone = self::PHONE): array
    {
        $id = $this->postJson('/api/v1/auth/otp/request', [
            'phone' => $phone, 'device_id' => $device, 'locale' => 'en',
        ])->assertOk()->json('data.challenge_id');
        $normalized = str_starts_with($phone, '+') ? $phone : '+88'.$phone;

        return $this->postJson('/api/v1/auth/otp/verify', [
            'challenge_id' => $id, 'device_id' => $device, 'locale' => 'en',
            'code' => Cache::get(LocalSmsProvider::key($normalized)),
        ])->assertOk()->json('data');
    }
}
