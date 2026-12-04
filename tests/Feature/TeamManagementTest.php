<?php

use App\Actions\Organisation\RemoveMembership;
use App\Actions\Organisation\UpdateMembershipRole;
use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

test('guests are redirected to the login page', function () {
    $this->get(route('team.index'))->assertRedirect(route('login'));
    $this->patch(route('team.members.update-role', 1), ['role' => 'manager'])
        ->assertRedirect(route('login'));
});

test('users without an organisation are redirected to the creation page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('team.index'))->assertRedirect(route('organisations.create'));
});

test('employees cannot open the team page', function () {
    [$organisation] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($employee->user);

    $this->get(route('team.index'))->assertForbidden();
});

test('employees cannot change team assignments or remove members', function () {
    [$organisation, , $ownerMembership] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($employee->user);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => $ownerMembership->user_id,
    ])->assertForbidden();

    $this->delete(route('team.members.destroy', $employee->user))
        ->assertForbidden();

    expect($organisation->memberships()->whereKey($employee->getKey())->exists())->toBeTrue();
});

test('the shared organisation capabilities match the actor role', function (OrganisationRole $role, bool $canViewTeam, bool $canInvite) {
    [$organisation] = organisationWithOwner();
    $member = addOrganisationMember($organisation, $role);
    $this->actingAs($member->user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('organisation.can.update', $role === OrganisationRole::Owner)
            ->where('organisation.can.view_team', $canViewTeam)
            ->where('organisation.can.invite', $canInvite));
})->with([
    'owner' => [OrganisationRole::Owner, true, true],
    'manager' => [OrganisationRole::Manager, true, false],
    'employee' => [OrganisationRole::Employee, false, false],
]);

test('an owner sees every member and can manage roles and teams', function () {
    [$organisation, $owner, $ownerMembership] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->get(route('team.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('team/Index')
            ->has('members.data', 3)
            ->where('members.total', 3)
            ->where('members.data.0.can.update_role', false)
            ->where('members.data.0.can.remove', false)
            ->where('members.data.1.can.update_role', true)
            ->where('members.data.1.can.remove', true)
            ->has('members.data.2.manager_options', 2)
            ->where('members.data.2.can_unassign_manager', true)
            ->where('members.data.2.can.remove', true)
            ->has('leadOptions', 2)
            ->where('filters.search', '')
            ->where('filters.role', null)
            ->where('filters.manager', ''));
});

test('a manager sees everyone but can only manage their own team', function () {
    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $ownReport = addOrganisationMember($organisation, OrganisationRole::Employee, $manager);
    $otherManager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $otherReport = addOrganisationMember($organisation, OrganisationRole::Employee, $otherManager);
    $unassigned = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($manager->user);

    $this->get(route('team.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('team/Index')
            ->has('members.data', 6)
            ->where('members.data.0.can.update_role', false)
            ->where('members.data.1.can.remove', false)
            ->where('members.data.2.can.remove', true)
            ->where('members.data.2.manager_options.0.id', $manager->user_id)
            ->where('members.data.3.can.remove', false)
            ->where('members.data.4.can.remove', false)
            ->has('members.data.4.manager_options', 0)
            ->where('members.data.5.can.remove', false)
            ->where('members.data.5.manager_options.0.id', $manager->user_id));
});

test('an owner can change a member role', function () {
    [$organisation, $owner] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-role', $employee->user), ['role' => 'manager'])
        ->assertRedirect();

    expect($organisation->roleOf($employee->user))->toBe(OrganisationRole::Manager);
});

test('a non-owner cannot change member roles', function (OrganisationRole $role) {
    [$organisation] = organisationWithOwner();
    $actor = addOrganisationMember($organisation, $role);
    $target = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($actor->user);

    $this->patch(route('team.members.update-role', $target->user), ['role' => 'manager'])
        ->assertForbidden();

    expect($organisation->roleOf($target->user))->toBe(OrganisationRole::Employee);
})->with([
    OrganisationRole::Manager,
    OrganisationRole::Employee,
]);

test('a role outside the enum fails validation', function () {
    [$organisation, $owner] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-role', $employee->user), ['role' => 'superuser'])
        ->assertSessionHasErrors('role');

    expect($organisation->roleOf($employee->user))->toBe(OrganisationRole::Employee);
});

test('nobody can change their own role', function () {
    [$organisation, $owner] = organisationWithOwner();
    $this->actingAs($owner);

    $this->patch(route('team.members.update-role', $owner), ['role' => 'employee'])
        ->assertForbidden();

    expect($organisation->roleOf($owner))->toBe(OrganisationRole::Owner);
});

test('the last owner cannot be demoted through the action', function () {
    [, , $ownerMembership] = organisationWithOwner();

    expect(fn () => app(UpdateMembershipRole::class)->handle($ownerMembership, OrganisationRole::Employee))
        ->toThrow(ValidationException::class);

    expect($ownerMembership->fresh()->role)->toBe(OrganisationRole::Owner);
});

test('an owner can be demoted when another owner remains', function () {
    [$organisation, , $firstOwner] = organisationWithOwner();
    $secondOwner = addOrganisationMember($organisation, OrganisationRole::Owner);
    $this->actingAs($secondOwner->user);

    $this->patch(route('team.members.update-role', $firstOwner->user), ['role' => 'manager'])
        ->assertRedirect();

    expect($organisation->roleOf($firstOwner->user))->toBe(OrganisationRole::Manager);
});

test('promoting an employee to manager removes them from their old team', function () {
    [$organisation, $owner] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee, $manager);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-role', $employee->user), ['role' => 'manager'])
        ->assertRedirect();

    expect($employee->fresh()->role)->toBe(OrganisationRole::Manager)
        ->and($employee->fresh()->manager_membership_id)->toBeNull();
});

test('demoting a manager leaves their reports unassigned', function () {
    [$organisation, $owner] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee, $manager);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-role', $manager->user), ['role' => 'employee'])
        ->assertRedirect();

    expect($manager->fresh()->role)->toBe(OrganisationRole::Employee)
        ->and($employee->fresh()->manager_membership_id)->toBeNull();
});

test('demoting an owner leaves their reports unassigned', function () {
    [$organisation, , $firstOwner] = organisationWithOwner();
    $secondOwner = addOrganisationMember($organisation, OrganisationRole::Owner);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee, $firstOwner);
    $this->actingAs($secondOwner->user);

    $this->patch(route('team.members.update-role', $firstOwner->user), ['role' => 'employee'])
        ->assertRedirect();

    expect($firstOwner->fresh()->role)->toBe(OrganisationRole::Employee)
        ->and($employee->fresh()->manager_membership_id)->toBeNull();
});

test('a member of another organisation returns a 404 when changing roles', function () {
    [$organisation, $owner] = organisationWithOwner();
    $otherOrganisation = Organisation::createWithOwner('Other Org', User::factory()->create());
    $stranger = addOrganisationMember($otherOrganisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-role', $stranger->user), ['role' => 'manager'])
        ->assertNotFound();

    expect($otherOrganisation->roleOf($stranger->user))->toBe(OrganisationRole::Employee);
});

test('an owner can assign an employee to any lead and later unassign them', function () {
    [$organisation, $owner, $ownerMembership] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => $manager->user_id,
    ])->assertRedirect();

    expect($employee->fresh()->manager_membership_id)->toBe($manager->getKey());

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => $ownerMembership->user_id,
    ])->assertRedirect();

    expect($employee->fresh()->manager_membership_id)->toBe($ownerMembership->getKey());

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => null,
    ])->assertRedirect();

    expect($employee->fresh()->manager_membership_id)->toBeNull();
});

test('a manager can claim an unassigned employee', function () {
    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($manager->user);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => $manager->user_id,
    ])->assertRedirect();

    expect($employee->fresh()->manager_membership_id)->toBe($manager->getKey());
});

test('a manager can release one of their own reports', function () {
    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee, $manager);
    $this->actingAs($manager->user);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => null,
    ])->assertRedirect();

    expect($employee->fresh()->manager_membership_id)->toBeNull();
});

test('a manager cannot claim an employee from another team', function () {
    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $otherManager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee, $otherManager);
    $this->actingAs($manager->user);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => $manager->user_id,
    ])->assertForbidden();

    expect($employee->fresh()->manager_membership_id)->toBe($otherManager->getKey());
});

test('a manager cannot assign an unassigned employee to another lead', function () {
    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $otherManager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($manager->user);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => $otherManager->user_id,
    ])->assertForbidden();

    expect($employee->fresh()->manager_membership_id)->toBeNull();
});

test('an employee cannot be selected as a team lead', function () {
    [$organisation, $owner] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $otherEmployee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => $otherEmployee->user_id,
    ])->assertForbidden();

    expect($employee->fresh()->manager_membership_id)->toBeNull();
});

test('a manager or owner cannot be assigned as a report', function () {
    [$organisation, $owner] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $otherManager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-manager', $manager->user), [
        'manager_user_id' => $otherManager->user_id,
    ])->assertForbidden();

    expect($manager->fresh()->manager_membership_id)->toBeNull();
});

test('a team lead from another organisation returns a 404', function () {
    [$organisation, $owner] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $otherOrganisation = Organisation::createWithOwner('Other Org', User::factory()->create());
    $stranger = addOrganisationMember($otherOrganisation, OrganisationRole::Manager);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => $stranger->user_id,
    ])->assertNotFound();

    expect($employee->fresh()->manager_membership_id)->toBeNull();
});

test('the manager id must be an integer', function () {
    [$organisation, $owner] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->patch(route('team.members.update-manager', $employee->user), [
        'manager_user_id' => 'not-an-id',
    ])->assertSessionHasErrors('manager_user_id');
});

test('an owner can remove a member without deleting their account', function () {
    [$organisation, $owner] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $employeeUser = $employee->user;
    $this->actingAs($owner);

    $this->delete(route('team.members.destroy', $employeeUser))
        ->assertRedirect();

    expect($organisation->memberships()->whereKey($employee->getKey())->exists())->toBeFalse()
        ->and(User::whereKey($employeeUser->getKey())->exists())->toBeTrue();
});

test('a member of another organisation returns a 404 when removed', function () {
    [, $owner] = organisationWithOwner();
    $otherOrganisation = Organisation::createWithOwner('Other Org', User::factory()->create());
    $stranger = addOrganisationMember($otherOrganisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->delete(route('team.members.destroy', $stranger->user))->assertNotFound();

    expect($otherOrganisation->memberships()->whereKey($stranger->getKey())->exists())->toBeTrue();
});

test('removing a manager leaves their reports unassigned', function () {
    [$organisation, $owner] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee, $manager);
    $this->actingAs($owner);

    $this->delete(route('team.members.destroy', $manager->user))
        ->assertRedirect();

    expect($organisation->memberships()->whereKey($manager->getKey())->exists())->toBeFalse()
        ->and($employee->fresh()->manager_membership_id)->toBeNull();
});

test('a manager can remove an employee in their own team', function () {
    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee, $manager);
    $this->actingAs($manager->user);

    $this->delete(route('team.members.destroy', $employee->user))
        ->assertRedirect();

    expect($organisation->memberships()->whereKey($employee->getKey())->exists())->toBeFalse();
});

test('a manager cannot remove members outside their own team', function () {
    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $otherManager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $unassigned = addOrganisationMember($organisation, OrganisationRole::Employee);
    $otherReport = addOrganisationMember($organisation, OrganisationRole::Employee, $otherManager);
    $this->actingAs($manager->user);

    $this->delete(route('team.members.destroy', $unassigned->user))->assertForbidden();
    $this->delete(route('team.members.destroy', $otherReport->user))->assertForbidden();
    $this->delete(route('team.members.destroy', $otherManager->user))->assertForbidden();

    expect($organisation->memberships()->whereKey($unassigned->getKey())->exists())->toBeTrue()
        ->and($organisation->memberships()->whereKey($otherReport->getKey())->exists())->toBeTrue()
        ->and($organisation->memberships()->whereKey($otherManager->getKey())->exists())->toBeTrue();
});

test('an owner cannot remove themselves', function () {
    [$organisation, $owner] = organisationWithOwner();
    $this->actingAs($owner);

    $this->delete(route('team.members.destroy', $owner))->assertForbidden();

    expect($organisation->roleOf($owner))->toBe(OrganisationRole::Owner);
});

test('the last owner cannot be removed through the action', function () {
    [, , $ownerMembership] = organisationWithOwner();

    expect(fn () => app(RemoveMembership::class)->handle($ownerMembership))
        ->toThrow(ValidationException::class);

    expect($ownerMembership->fresh())->not->toBeNull();
});

test('a removed user is redirected to create an organisation on their next request', function () {
    [$organisation, $owner] = organisationWithOwner();
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $employeeUser = $employee->user;
    $this->actingAs($owner);

    $this->delete(route('team.members.destroy', $employeeUser));

    $this->actingAs($employeeUser)
        ->get(route('dashboard'))
        ->assertRedirect(route('organisations.create'));
});

test('the team list can be searched by name or email', function () {
    [$organisation, $owner] = organisationWithOwner();
    $alice = User::factory()->create(['name' => 'Alice Smith', 'email' => 'alice@example.com']);
    addOrganisationMember($organisation, OrganisationRole::Employee, null, $alice);
    addOrganisationMember($organisation, OrganisationRole::Employee, null, User::factory()->create(['name' => 'Bob Jones']));
    $this->actingAs($owner);

    $this->get(route('team.index', ['search' => 'alice']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('members.data', 1)
            ->where('members.data.0.email', 'alice@example.com')
            ->where('filters.search', 'alice'));
});

test('the team list can be filtered by role and team lead', function () {
    [$organisation, $owner, $ownerMembership] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee, $manager);
    $unassigned = addOrganisationMember($organisation, OrganisationRole::Employee);
    $ownerReport = addOrganisationMember($organisation, OrganisationRole::Employee, $ownerMembership);
    $this->actingAs($owner);

    $this->get(route('team.index', ['role' => 'employee']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('members.data', 3)
            ->where('filters.role', 'employee'));

    $this->get(route('team.index', ['manager' => 'me']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters.manager', 'me')
            ->where('filters.role', null)
            ->has('members.data', 1)
            ->where('members.data.0.id', $ownerReport->user_id));

    $this->get(route('team.index', ['manager' => 'unassigned']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('members.data', 1)
            ->where('members.data.0.id', $unassigned->user_id));
});

test('the team list can be filtered by a specific team lead', function () {
    [$organisation, $owner] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $report = addOrganisationMember($organisation, OrganisationRole::Employee, $manager);
    addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->get(route('team.index', ['manager' => $manager->user_id]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('members.data', 1)
            ->where('members.data.0.id', $report->user_id)
            ->where('filters.manager', (string) $manager->user_id));
});

test('the team lead filter must reference a member of the organisation', function () {
    [$organisation, $owner] = organisationWithOwner();
    $otherOrganisation = Organisation::createWithOwner('Other Org', User::factory()->create());
    $stranger = addOrganisationMember($otherOrganisation, OrganisationRole::Manager);
    $this->actingAs($owner);

    $this->get(route('team.index', ['manager' => $stranger->user_id]))
        ->assertSessionHasErrors('manager');

    $this->get(route('team.index', ['manager' => 'not-an-id']))
        ->assertSessionHasErrors('manager');
});

test('the team list is paginated', function () {
    [$organisation, $owner] = organisationWithOwner();

    foreach (range(1, 16) as $index) {
        addOrganisationMember($organisation, OrganisationRole::Employee);
    }

    $this->actingAs($owner);

    $this->get(route('team.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('members.data', 15)
            ->where('members.total', 17)
            ->where('members.current_page', 1)
            ->where('members.last_page', 2));
});
