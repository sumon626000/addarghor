<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Resources\Packages\Pages\ListPackages;
use App\Models\MembershipPackage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MembershipPackageSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipPackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_catalog_is_draft_and_public_api_exposes_only_explicitly_published_rows(): void
    {
        $this->seed();
        $this->assertDatabaseCount('membership_packages', 5);
        $this->assertDatabaseHas('membership_packages', ['code' => 'night-meal', 'price_bdt' => 500, 'published' => false]);
        $this->getJson('/api/v1/packages')->assertOk()->assertJsonPath('data.packages', []);
        $this->getJson('/api/v1/packages/membership-6m')->assertNotFound();
        $this->getJson('/api/v1/packages/membership-12m')->assertNotFound();

        $package = MembershipPackage::query()->where('code', 'membership-6m')->firstOrFail();
        $admin = $this->staff(StaffRole::Admin);
        $this->actingAs($admin)->get('/admin/packages')->assertForbidden();
        $this->assertThrows(
            fn () => PackageResource::savePackage($package, ['published' => true]),
            AuthorizationException::class,
        );

        $super = $this->staff(StaffRole::SuperAdmin);
        $this->actingAs($super)->get('/admin/packages')->assertOk();
        Livewire::test(ListPackages::class)
            ->callTableAction('edit', $package, data: ['price_bdt' => 3200, 'published' => true])
            ->assertHasNoActionErrors();
        $this->seed(MembershipPackageSeeder::class);

        $response = $this->getJson('/api/v1/packages')->assertOk()->assertJsonCount(1, 'data.packages')
            ->assertJsonPath('data.packages.0.price_bdt', 3200)
            ->assertJsonPath('data.packages.0.booking_total', 6)
            ->assertJsonPath('data.packages.0.booking_per_month', 1)
            ->assertJsonPath('data.packages.0.currency', 'BDT');
        $this->withHeader('If-None-Match', $response->headers->get('ETag'))->getJson('/api/v1/packages')->assertStatus(304);
        $this->getJson('/api/v1/packages/membership-6m')->assertOk()->assertJsonPath('data.duration_months', 6);
        $this->assertDatabaseHas('audit_logs', ['staff_user_id' => $super->id, 'action' => 'package.saved']);
    }

    private function staff(StaffRole $role): User
    {
        $actor = User::factory()->create(['role_id' => Role::query()->where('name', $role->value)->value('id')]);
        $actor->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        return $actor;
    }
}
