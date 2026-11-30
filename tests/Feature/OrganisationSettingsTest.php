<?php

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

function memberOfOrganisation(Organisation $organisation, OrganisationRole $role): User
{
    $user = User::factory()->create();
    $organisation->users()->attach($user, ['role' => $role->value]);

    return $user;
}

test('users without an organisation are redirected to the creation page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('organisation.edit'))->assertRedirect(route('organisations.create'));
});

test('a member can view the organisation settings page', function () {
    $user = User::factory()->create();
    $organisation = Organisation::createWithOwner('Acme Inc.', $user);
    $this->actingAs($user);

    $this->get(route('organisation.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Organisation')
            ->where('organisation.name', 'Acme Inc.')
            ->has('members', 1)
            ->where('members.0.role', 'owner')
            ->where('canManageMembers', true));
});

test('the organisation name can be updated', function () {
    $user = User::factory()->create();
    Organisation::createWithOwner('Acme Inc.', $user);
    $this->actingAs($user);

    $this->patch(route('organisation.update'), ['name' => 'Acme Corporation'])
        ->assertRedirect();

    expect(Organisation::sole()->name)->toBe('Acme Corporation');
});

test('the organisation name is required', function () {
    $user = User::factory()->create();
    Organisation::createWithOwner('Acme Inc.', $user);
    $this->actingAs($user);

    $this->patch(route('organisation.update'), ['name' => ''])
        ->assertSessionHasErrors('name');
});

test('an owner can change a member role', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $member = memberOfOrganisation($organisation, OrganisationRole::Employee);
    $this->actingAs($organisation->users()->where('organisation_user.role', 'owner')->first());

    $this->patch(route('organisation.members.update', $member), ['role' => 'manager'])
        ->assertRedirect();

    expect($organisation->roleOf($member))->toBe(OrganisationRole::Manager);
});

test('a non-owner cannot change member roles', function (OrganisationRole $role) {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $actor = memberOfOrganisation($organisation, $role);
    $target = memberOfOrganisation($organisation, OrganisationRole::Employee);
    $this->actingAs($actor);

    $this->patch(route('organisation.members.update', $target), ['role' => 'manager'])
        ->assertForbidden();

    expect($organisation->roleOf($target))->toBe(OrganisationRole::Employee);
})->with([
    OrganisationRole::Manager,
    OrganisationRole::Employee,
]);

test('a non-owner cannot update organisation settings', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $actor = memberOfOrganisation($organisation, OrganisationRole::Manager);
    $this->actingAs($actor);

    $this->patch(route('organisation.update'), ['name' => 'Hacked'])->assertForbidden();

    expect(Organisation::sole()->name)->toBe('Acme Inc.');
});

test('changing a role to a value outside the enum fails validation', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $member = memberOfOrganisation($organisation, OrganisationRole::Employee);
    $owner = $organisation->users()->where('organisation_user.role', 'owner')->first();
    $this->actingAs($owner);

    $this->patch(route('organisation.members.update', $member), ['role' => 'superuser'])
        ->assertSessionHasErrors('role');
});

test('the last owner cannot be demoted', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $owner = $organisation->users()->where('organisation_user.role', 'owner')->first();
    $this->actingAs($owner);

    $this->patch(route('organisation.members.update', $owner), ['role' => 'employee'])
        ->assertSessionHasErrors('role');

    expect($organisation->roleOf($owner))->toBe(OrganisationRole::Owner);
});

test('an owner can be demoted when another owner remains', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $firstOwner = $organisation->users()->where('organisation_user.role', 'owner')->first();
    $secondOwner = memberOfOrganisation($organisation, OrganisationRole::Owner);
    $this->actingAs($secondOwner);

    $this->patch(route('organisation.members.update', $firstOwner), ['role' => 'manager'])
        ->assertRedirect();

    expect($organisation->roleOf($firstOwner))->toBe(OrganisationRole::Manager);
});

test('a member of another organisation returns a 404', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $owner = $organisation->users()->where('organisation_user.role', 'owner')->first();

    $stranger = memberOfOrganisation(
        Organisation::createWithOwner('Other Org', User::factory()->create()),
        OrganisationRole::Employee,
    );

    $this->actingAs($owner);

    $this->patch(route('organisation.members.update', $stranger), ['role' => 'manager'])
        ->assertNotFound();
});
