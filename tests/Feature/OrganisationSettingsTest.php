<?php

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

test('users without an organisation are redirected to the creation page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('organisation.edit'))->assertRedirect(route('organisations.create'));
});

test('an owner can view and edit the organisation settings page', function () {
    $user = User::factory()->create();
    Organisation::createWithOwner('Acme Inc.', $user);
    $this->actingAs($user);

    $this->get(route('organisation.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Organisation')
            ->where('organisation.current.name', 'Acme Inc.')
            ->where('organisation.can.update', true));
});

test('non-owners can view the organisation settings page read-only', function (OrganisationRole $role) {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $member = addOrganisationMember($organisation, $role)->user;
    $this->actingAs($member);

    $this->get(route('organisation.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Organisation')
            ->where('organisation.current.name', 'Acme Inc.')
            ->where('organisation.can.update', false));
})->with([
    OrganisationRole::Manager,
    OrganisationRole::Employee,
]);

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

test('a non-owner cannot update organisation settings', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $actor = addOrganisationMember($organisation, OrganisationRole::Manager)->user;
    $this->actingAs($actor);

    $this->patch(route('organisation.update'), ['name' => 'Hacked'])->assertForbidden();

    expect(Organisation::sole()->name)->toBe('Acme Inc.');
});
