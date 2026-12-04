<?php

namespace Tests\Feature;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Filament\Pages\ActionLogPage;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\StaffRoleManager;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_seeded_roles_enforce_panel_and_permission_boundaries(): void
    {
        $member = $this->userWithRole(StaffRole::Member);
        $moderator = $this->userWithRole(StaffRole::Moderator);
        $admin = $this->userWithRole(StaffRole::Admin);
        $superAdmin = $this->userWithRole(StaffRole::SuperAdmin);
        $panel = Filament::getPanel('admin');

        $this->assertFalse($member->canAccessPanel($panel));
        $this->assertTrue($moderator->canAccessPanel($panel));
        $this->assertTrue($moderator->can(StaffPermission::ModerateMessages->value));
        $this->assertFalse($moderator->can(StaffPermission::ViewActionLog->value));
        $this->assertTrue($admin->can(StaffPermission::ViewActionLog->value));
        $this->assertFalse($admin->can(StaffPermission::ManageStaff->value));
        $this->assertTrue($superAdmin->can(StaffPermission::ManageStaff->value));
        $this->assertTrue($superAdmin->canAccessPanel($panel));
        $this->assertFalse($moderator->can('viewAny', AuditLog::class));
        $this->assertTrue($admin->can('viewAny', AuditLog::class));
        $this->assertFalse($superAdmin->can('update', new AuditLog));

        $this->actingAs($member)->get('/admin')->assertForbidden();
    }

    public function test_action_log_page_is_authorized_by_the_read_only_policy(): void
    {
        $moderator = $this->userWithRole(StaffRole::Moderator);
        $admin = $this->userWithRole(StaffRole::Admin);

        $this->actingAs($moderator);
        $this->assertFalse(ActionLogPage::canAccess());

        $this->actingAs($admin);
        $this->assertTrue(ActionLogPage::canAccess());
    }

    public function test_action_log_filters_return_only_matching_records(): void
    {
        $staff = $this->userWithRole(StaffRole::Admin);
        $logger = app(AuditLogger::class);
        $match = $logger->record('staff.login', $staff, actor: $staff);
        $logger->record('staff.logout', $staff, actor: $staff);

        request()->query->add([
            'staff' => (string) $staff->getKey(),
            'action' => 'staff.login',
        ]);

        $records = app(ActionLogPage::class)->getRecords();

        $this->assertSame(1, $records->total());
        $this->assertSame($match->getKey(), $records->first()->getKey());
    }

    public function test_action_log_rejects_malformed_filter_values(): void
    {
        request()->query->set('staff', 'not-an-id');

        $this->expectException(ValidationException::class);
        app(ActionLogPage::class)->getRecords();
    }

    public function test_admin_panel_requires_totp_and_a_recovery_path(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertTrue($panel->isMultiFactorAuthenticationRequired());
        $this->assertInstanceOf(
            AppAuthentication::class,
            $panel->getMultiFactorAuthenticationProviders()['app'],
        );
        $this->assertTrue($panel->getMultiFactorAuthenticationProviders()['app']->isRecoverable());
    }

    public function test_staff_without_totp_cannot_enter_the_panel_until_enrollment(): void
    {
        $staff = $this->userWithRole(StaffRole::Admin);
        $this->actingAs($staff)
            ->get('/admin')
            ->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
    }

    public function test_both_admin_locales_render_and_can_be_switched(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('সাইন ইন করুন')
            ->assertSee('English');

        $this->get('/admin/language/en')
            ->assertRedirect('/admin')
            ->assertSessionHas('admin_locale', 'en');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Sign in');
    }

    public function test_audit_records_redact_secrets_and_are_database_immutable(): void
    {
        $staff = $this->userWithRole(StaffRole::Admin);
        $entry = app(AuditLogger::class)->record(
            'staff.test',
            $staff,
            before: ['role' => 'moderator'],
            after: [
                'role' => 'admin',
                'password' => 'never-store-this',
                'nested' => ['api_key' => 'also-secret'],
            ],
            actor: $staff,
            ipAddress: '192.0.2.10',
        );

        $this->assertSame('moderator', $entry->before_state['role']);
        $this->assertSame('[redacted]', $entry->after_state['password']);
        $this->assertSame('[redacted]', $entry->after_state['nested']['api_key']);
        $this->assertSame('192.0.2.10', $entry->ip_address);
        $this->assertFalse($staff->can('update', $entry));
        $this->assertFalse($staff->can('delete', $entry));

        try {
            AuditLog::query()->whereKey($entry->getKey())->update(['action' => 'tampered']);
            $this->fail('The database must reject audit-log updates.');
        } catch (QueryException) {
            $this->assertSame('staff.test', $entry->fresh()->action);
        }

        try {
            AuditLog::query()->whereKey($entry->getKey())->delete();
            $this->fail('The database must reject audit-log deletion.');
        } catch (QueryException) {
            $this->assertDatabaseHas('audit_logs', ['id' => $entry->getKey()]);
        }
    }

    public function test_totp_secrets_are_encrypted_hidden_and_audited_without_secret_values(): void
    {
        $staff = $this->userWithRole(StaffRole::Admin);
        $secret = 'JBSWY3DPEHPK3PXP';

        $staff->saveAppAuthenticationSecret($secret);

        $this->assertSame($secret, $staff->getAppAuthenticationSecret());
        $this->assertNotSame($secret, $staff->getRawOriginal('app_authentication_secret'));
        $this->assertArrayNotHasKey('app_authentication_secret', $staff->toArray());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'staff.two_factor_changed',
            'target_id' => (string) $staff->getKey(),
        ]);
        $this->assertStringNotContainsString(
            $secret,
            json_encode(AuditLog::query()->get()->toArray(), JSON_THROW_ON_ERROR),
        );
    }

    public function test_console_provisioning_creates_and_audits_a_strong_staff_account(): void
    {
        $this->artisan('admin:create-user')
            ->expectsQuestion('Operator name', 'Owner operator')
            ->expectsQuestion('Staff name', 'Owner')
            ->expectsQuestion('Staff email', 'owner@example.test')
            ->expectsChoice('Staff role', 'super_admin', ['moderator', 'admin', 'super_admin'])
            ->expectsQuestion('Password (minimum 14 characters)', 'Correct-Horse-Battery-42!')
            ->expectsQuestion('Confirm password', 'Correct-Horse-Battery-42!')
            ->expectsConfirmation('Create super_admin account for owner@example.test?', 'yes')
            ->expectsOutput('Staff account created. Authenticator setup is required at first login.')
            ->assertExitCode(0);

        $staff = User::query()->where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('Correct-Horse-Battery-42!', $staff->password));
        $this->assertTrue($staff->hasRole(StaffRole::SuperAdmin));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'staff.created',
            'target_id' => (string) $staff->getKey(),
            'actor_name' => 'Owner operator',
        ]);
        $this->assertStringNotContainsString(
            'Correct-Horse-Battery-42!',
            json_encode(AuditLog::query()->get()->toArray(), JSON_THROW_ON_ERROR),
        );
    }

    public function test_only_super_admin_can_change_staff_roles_and_change_is_audited(): void
    {
        $superAdmin = $this->userWithRole(StaffRole::SuperAdmin);
        $admin = $this->userWithRole(StaffRole::Admin);
        $moderatorRole = Role::query()->where('name', StaffRole::Moderator->value)->firstOrFail();

        app(StaffRoleManager::class)->assign($superAdmin, $admin, $moderatorRole);

        $this->assertTrue($admin->fresh()->hasRole(StaffRole::Moderator));
        $this->assertDatabaseHas('audit_logs', [
            'staff_user_id' => $superAdmin->getKey(),
            'action' => 'staff.role_changed',
            'target_id' => (string) $admin->getKey(),
        ]);

        $this->expectException(AuthorizationException::class);
        app(StaffRoleManager::class)->assign(
            $admin,
            $superAdmin,
            Role::query()->where('name', StaffRole::Member->value)->firstOrFail(),
        );
    }

    private function userWithRole(StaffRole $role): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->where('name', $role->value)->value('id'),
            'password' => Hash::make('Correct-Horse-Battery-42!'),
        ]);
    }
}
