<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Mail\EmailChallengeCode;
use App\Models\Role;
use App\Models\User;
use App\Services\PublicConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailEnrollmentRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_owner_can_finish_abandoned_email_enrollment(): void
    {
        $this->enableEmailLogin();
        Mail::fake();
        $email = 'new-member@example.test';
        $device = (string) Str::uuid();
        $input = ['email' => $email, 'device_id' => $device, 'locale' => 'bn'];

        $this->postJson('/api/v1/auth/email/register', $input + ['password' => 'initial-test-password'])->assertOk();
        $user = User::query()->where('email', $email)->sole();
        $this->assertNull($user->email_verified_at);

        $this->travel(61)->seconds();
        $challenge = $this->postJson('/api/v1/auth/email/forgot', $input)->assertOk()->json('data.challenge_id');
        $code = Mail::queued(EmailChallengeCode::class)->last()->content()->with['code'];
        $reset = ['device_id' => $device, 'challenge_id' => $challenge, 'code' => $code, 'password' => 'updated-test-password'];
        $this->postJson('/api/v1/auth/email/reset', $reset)->assertOk()->assertJsonPath('data.saved', true);
        $this->assertNotNull($user->refresh()->email_verified_at);
        $this->assertTrue(Hash::check('updated-test-password', $user->password));
        $this->postJson('/api/v1/auth/email/reset', $reset)->assertUnprocessable();
    }

    public function test_unverified_legacy_phone_email_does_not_receive_recovery_code(): void
    {
        $this->enableEmailLogin();
        Mail::fake();
        $role = Role::query()->where('name', StaffRole::Member->value)->sole();
        $user = User::factory()->create(['role_id' => $role->id, 'email_verified_at' => null, 'phone' => '+8801712345678']);
        $this->postJson('/api/v1/auth/email/forgot', [
            'email' => $user->email, 'device_id' => (string) Str::uuid(), 'locale' => 'en',
        ])->assertOk()->assertJsonStructure(['data' => ['challenge_id']]);
        Mail::assertNothingQueued();
    }

    private function enableEmailLogin(): void
    {
        $this->seed();
        $role = Role::query()->where('name', StaffRole::SuperAdmin->value)->sole();
        $admin = User::factory()->create(['role_id' => $role->id]);
        app(PublicConfiguration::class)->save($admin, ['launch_profile' => 'FULL']);
    }
}
