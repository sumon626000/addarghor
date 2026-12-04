<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Pages\AppSettings;
use App\Models\Role;
use App\Models\User;
use App\Services\DemoMembers;
use App\Services\PublicConfiguration;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Part03Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_config_defaults_etag_profile_and_explicit_off_override(): void
    {
        $initial = $this->getJson('/api/v1/config')
            ->assertOk()
            ->assertJsonPath('data.launch_profile', 'CLIENT')
            ->assertJsonPath('data.flags.membership_required', true)
            ->assertJsonPath('data.flags.dark_theme', false)
            ->assertJsonPath('data.version', 1);
        $this->withHeader('If-None-Match', $initial->headers->get('ETag'))
            ->getJson('/api/v1/config')->assertStatus(304);

        $superAdmin = $this->userWithRole(StaffRole::SuperAdmin);
        app(PublicConfiguration::class)->save($superAdmin, [
            'launch_profile' => 'FULL',
            'flag_overrides' => ['dark_theme' => false, 'nav_style' => 'five_tabs_profile_top'],
            'company' => ['name' => 'Addar Ghor', 'internal' => 'not public'],
            'private_setting' => 'not public',
        ]);

        $this->getJson('/api/v1/config')
            ->assertOk()
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.flags.auth_method', 'email_otp')
            ->assertJsonPath('data.flags.membership_required', false)
            ->assertJsonPath('data.flags.dark_theme', false)
            ->assertJsonPath('data.flags.nav_style', 'five_tabs_profile_top')
            ->assertJsonPath('data.company.name', 'Addar Ghor')
            ->assertJsonMissingPath('data.company.internal')
            ->assertJsonMissingPath('data.private_setting');
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated', 'staff_user_id' => $superAdmin->id]);
    }

    public function test_every_flag_can_be_overridden_independently_in_both_profiles(): void
    {
        $superAdmin = $this->userWithRole(StaffRole::SuperAdmin);
        $settings = app(PublicConfiguration::class);
        $profileDefaults = [
            'CLIENT' => PublicConfiguration::CLIENT_FLAGS,
            'FULL' => array_replace(PublicConfiguration::CLIENT_FLAGS, PublicConfiguration::FULL_OVERRIDES),
        ];
        $variants = [
            'auth_method' => ['mobile_otp', 'email_otp'],
            'min_age' => [13, 18],
            'nav_style' => ['six_tabs', 'five_tabs_profile_top'],
        ];
        foreach ($profileDefaults as $profile => $defaults) {
            foreach (array_keys($defaults) as $flag) {
                foreach ($variants[$flag] ?? [true, false] as $value) {
                    $settings->save($superAdmin, ['launch_profile' => $profile, 'flag_overrides' => [$flag => $value]]);
                    $this->getJson('/api/v1/config')->assertOk()
                        ->assertJsonPath('data.launch_profile', $profile)
                        ->assertJsonPath('data.flags', array_replace($defaults, [$flag => $value]));
                }
            }
        }
    }

    public function test_filament_settings_validate_and_save_an_override(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->userWithRole(StaffRole::SuperAdmin));

        Livewire::test(AppSettings::class)
            ->fillForm(['company' => ['email' => 'invalid']])
            ->call('save')
            ->assertHasFormErrors(['company.email' => 'email'])
            ->fillForm([
                'company' => ['email' => 'help@example.test'],
                'launch_profile' => 'FULL',
                'flag_overrides' => ['dark_theme' => 'off'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->getJson('/api/v1/config')->assertJsonPath('data.flags.dark_theme', false);
    }

    public function test_ordinary_admin_cannot_open_or_write_settings(): void
    {
        $admin = $this->userWithRole(StaffRole::Admin);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($admin)->get('/admin/settings')->assertForbidden();
        $this->assertFalse(AppSettings::canAccess());
        $this->assertThrows(
            fn () => app(PublicConfiguration::class)->save($admin, ['launch_profile' => 'FULL']),
            HttpException::class,
        );
    }

    public function test_demo_command_is_idempotent_removal_preserves_real_members_and_production_is_denied(): void
    {
        $real = $this->userWithRole(StaffRole::Member);
        $this->artisan('demo:seed')->assertSuccessful();
        $this->artisan('demo:seed')->assertSuccessful();
        $this->assertSame(5, User::query()->where('is_demo', true)->count());
        $this->assertSame(5, app(DemoMembers::class)->remove());
        $this->assertDatabaseHas('users', ['id' => $real->id, 'is_demo' => false]);

        $this->app->instance('env', 'production');
        $this->artisan('demo:seed')->assertFailed();
        $this->assertFalse(app(PublicConfiguration::class)->snapshot()['demo_badge']);
    }

    private function userWithRole(StaffRole $role): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->where('name', $role->value)->value('id'),
        ]);
    }
}
