<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Resources\Members\Pages\ListMembers;
use App\Filament\Resources\Members\Pages\ViewMember;
use App\Models\Role;
use App\Models\User;
use App\Services\MemberAdministration;
use App\Services\MemberSessions;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MemberAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_moderator_gets_only_masked_member_details_and_cannot_mutate(): void
    {
        $moderator = $this->staff(StaffRole::Moderator);
        $member = app(MemberAdministration::class)->add($this->staff(StaffRole::Admin), [
            'name' => 'Masked Member', 'phone' => '01900005111', 'locale' => 'en',
        ]);

        $this->actingAs($moderator)->get('/admin/members')->assertOk()
            ->assertSee('Masked Member')->assertSee('•••• 5111')->assertDontSee('+8801900005111');
        $this->get('/admin/members/'.$member->id)->assertOk()
            ->assertSee('•••• 5111')->assertDontSee('+8801900005111');

        Livewire::test(ViewMember::class, ['record' => $member->id])
            ->assertActionHidden('revealPhone')
            ->assertActionHidden('changeStatus')
            ->assertActionHidden('forceLogout');
        $this->assertThrows(
            fn () => app(MemberAdministration::class)->changeStatus($moderator, $member, 'banned', 'Denied'),
            AuthorizationException::class,
        );
        Livewire::test(ListMembers::class)
            ->searchTable('01900005111')
            ->assertCanNotSeeTableRecords([$member]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'member.phone_viewed']);
    }

    public function test_admin_actions_adjust_access_change_status_and_revoke_sessions(): void
    {
        $admin = $this->staff(StaffRole::Admin);
        $operations = app(MemberAdministration::class);
        $this->actingAs($admin);
        Livewire::test(ListMembers::class)
            ->assertActionVisible('addMember')
            ->assertActionHidden('exportMembers')
            ->callAction('addMember', data: ['name' => 'Manual Member', 'phone' => '01900005112', 'locale' => 'en'])
            ->assertHasNoActionErrors();
        $member = User::query()->where('phone', '+8801900005112')->firstOrFail();
        $this->assertSame('+8801900005112', $operations->revealPhone($admin, $member));
        $this->assertDatabaseHas('audit_logs', ['staff_user_id' => $admin->id, 'action' => 'member.phone_viewed', 'target_id' => (string) $member->id]);

        Livewire::test(ViewMember::class, ['record' => $member->id])
            ->callAction('adjustAccess', data: ['direction' => 'extend', 'days' => 14, 'reason' => 'Manual access'])
            ->assertHasNoActionErrors()
            ->callAction('changeStatus', data: ['status' => 'suspended', 'reason' => 'Manual review'])
            ->assertHasNoActionErrors();
        $this->assertFalse(app(MemberSessions::class)->account($member->fresh())['membership_required']);
        $this->assertSame('suspended', $member->fresh()->account_status);
        Livewire::test(ListMembers::class)
            ->searchTable('01900005112')
            ->filterTable('state', 'suspended')
            ->assertCanSeeTableRecords([$member])
            ->filterTable('state', 'banned')
            ->assertCanNotSeeTableRecords([$member]);

        $session = app(MemberSessions::class)->login($member->phone, (string) Str::uuid(), 'en');
        $operations->forceLogout($admin, $member, 'Requested device reset');
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$session['access_token']])->assertUnauthorized();
        $this->assertDatabaseHas('audit_logs', ['action' => 'member.sessions_revoked', 'target_id' => (string) $member->id]);

        $operations->adjustAccess($admin, $member, 15, 'shorten', 'Revoke manual access');
        $this->assertTrue(app(MemberSessions::class)->account($member->fresh())['membership_required']);
        $this->assertThrows(fn () => $operations->forceLogout($admin, $this->staff(StaffRole::Moderator), 'Denied'), ModelNotFoundException::class);
    }

    public function test_csv_is_super_admin_only_and_escapes_spreadsheet_formulas(): void
    {
        $superAdmin = $this->staff(StaffRole::SuperAdmin);
        $admin = $this->staff(StaffRole::Admin);
        $operations = app(MemberAdministration::class);
        $operations->add($admin, ['name' => '=Test Formula', 'phone' => '01900005113', 'locale' => 'bn']);
        $this->assertThrows(fn () => $operations->export($admin), AuthorizationException::class);

        ob_start();
        $response = $operations->export($superAdmin);
        $response->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString("'=Test Formula", $csv);
        $this->assertStringContainsString("'+8801900005113", $csv);
        $this->assertStringNotContainsString($admin->name, $csv);
        $this->assertDatabaseHas('audit_logs', ['action' => 'member.csv_exported', 'staff_user_id' => $superAdmin->id]);
    }

    private function staff(StaffRole $role): User
    {
        $user = User::factory()->create([
            'role_id' => Role::query()->where('name', $role->value)->value('id'),
        ]);
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        return $user;
    }
}
