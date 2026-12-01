<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\PlatformRoleAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationAndOrganizationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_an_organization(): void
    {
        $organization = Organization::create([
            'name' => 'Kelompok Tani A',
            'type' => Organization::TYPE_RECIPIENT,
        ]);

        $this->get(route('organizations.show', $organization))
            ->assertRedirect(route('login'));
    }

    public function test_invited_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.test',
            'password' => 'valid-password',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'valid-password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_recipient_can_view_an_organization_they_belong_to(): void
    {
        $user = User::factory()->create();
        $organization = Organization::create([
            'name' => 'Kelompok Tani A',
            'type' => Organization::TYPE_RECIPIENT,
        ]);
        $organization->memberships()->create([
            'user_id' => $user->id,
            'status' => OrganizationMembership::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)
            ->get(route('organizations.show', $organization))
            ->assertOk()
            ->assertSee('Kelompok Tani A');
    }

    public function test_recipient_cannot_view_another_organization(): void
    {
        $user = User::factory()->create();
        $ownOrganization = Organization::create([
            'name' => 'Kelompok Tani A',
            'type' => Organization::TYPE_RECIPIENT,
        ]);
        $otherOrganization = Organization::create([
            'name' => 'Kelompok Tani B',
            'type' => Organization::TYPE_RECIPIENT,
        ]);
        $ownOrganization->memberships()->create([
            'user_id' => $user->id,
            'status' => OrganizationMembership::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)
            ->get(route('organizations.show', $otherOrganization))
            ->assertForbidden();
    }

    public function test_one_user_can_accept_invitations_to_multiple_organizations(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.test',
        ]);
        $firstOrganization = Organization::create([
            'name' => 'Kelompok Tani A',
            'type' => Organization::TYPE_RECIPIENT,
        ]);
        $secondOrganization = Organization::create([
            'name' => 'Kelompok Tani B',
            'type' => Organization::TYPE_RECIPIENT,
        ]);
        $firstOrganization->memberships()->create([
            'user_id' => $user->id,
            'status' => OrganizationMembership::STATUS_ACTIVE,
        ]);
        $token = Str::random(64);
        Invitation::create([
            'email' => $user->email,
            'scope' => Invitation::SCOPE_RECIPIENT,
            'organization_id' => $secondOrganization->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($user)
            ->post(route('invitations.accept', $token))
            ->assertRedirect(route('organizations.show', $secondOrganization));

        $this->assertDatabaseHas('organization_memberships', [
            'user_id' => $user->id,
            'organization_id' => $firstOrganization->id,
            'status' => OrganizationMembership::STATUS_ACTIVE,
        ]);
        $this->assertDatabaseHas('organization_memberships', [
            'user_id' => $user->id,
            'organization_id' => $secondOrganization->id,
            'status' => OrganizationMembership::STATUS_ACTIVE,
        ]);

        $this->actingAs($user)
            ->get(route('organizations.index'))
            ->assertOk()
            ->assertSee('Kelompok Tani A')
            ->assertSee('Kelompok Tani B');
    }

    public function test_platform_manager_can_view_organizations_across_the_platform(): void
    {
        $manager = User::factory()->create();
        PlatformRoleAssignment::create([
            'user_id' => $manager->id,
            'role' => PlatformRoleAssignment::ROLE_MANAGER,
        ]);
        $organization = Organization::create([
            'name' => 'Kelompok Tani A',
            'type' => Organization::TYPE_RECIPIENT,
        ]);

        $this->actingAs($manager)
            ->get(route('platform.organizations.index'))
            ->assertOk()
            ->assertSee('Kelompok Tani A');

        $this->get(route('organizations.show', $organization))
            ->assertOk()
            ->assertSee('Kelompok Tani A');
    }

    public function test_regular_recipient_cannot_access_platform_wide_organization_list(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('platform.organizations.index'))
            ->assertForbidden();
    }

    public function test_invitation_creates_membership_without_open_registration_or_user_selected_role(): void
    {
        $organization = Organization::create([
            'name' => 'Kelompok Tani A',
            'type' => Organization::TYPE_RECIPIENT,
        ]);
        $token = Str::random(64);
        $invitation = Invitation::create([
            'email' => 'invitee@example.test',
            'scope' => Invitation::SCOPE_RECIPIENT,
            'organization_id' => $organization->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
        ]);

        $this->get('/register')->assertNotFound();

        $this->post(route('invitations.accept', $token), [
            'name' => 'Invitee',
            'password' => 'valid-password',
            'password_confirmation' => 'valid-password',
            'scope' => Invitation::SCOPE_MANAGER,
        ])->assertRedirect(route('organizations.show', $organization));

        $user = User::where('email', 'invitee@example.test')->firstOrFail();
        $this->assertDatabaseHas('organization_memberships', [
            'user_id' => $user->id,
            'organization_id' => $organization->id,
            'status' => OrganizationMembership::STATUS_ACTIVE,
        ]);
        $this->assertDatabaseMissing('platform_role_assignments', [
            'user_id' => $user->id,
            'role' => PlatformRoleAssignment::ROLE_MANAGER,
        ]);
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_trusted_console_can_issue_an_invitation_without_a_mail_transport(): void
    {
        $organization = Organization::create([
            'name' => 'Kelompok Tani A',
            'type' => Organization::TYPE_RECIPIENT,
        ]);

        $this->artisan('arunaya:invite', [
            'email' => 'invitee@example.test',
            'scope' => Invitation::SCOPE_RECIPIENT,
            '--organization' => $organization->id,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('invitations', [
            'email' => 'invitee@example.test',
            'scope' => Invitation::SCOPE_RECIPIENT,
            'organization_id' => $organization->id,
        ]);
    }
}
