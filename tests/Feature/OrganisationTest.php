<?php

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get(route('organisations.create'))->assertRedirect(route('login'));
    $this->post(route('organisations.store'))->assertRedirect(route('login'));
});

test('users without an organisation are redirected from the dashboard to the creation page', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertRedirect(route('organisations.create'));
});

test('the organisation creation page renders for users without an organisation', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('organisations.create'))->assertOk();
});

test('users with an organisation are redirected away from the creation page', function () {
    $user = User::factory()->create();
    Organisation::createWithOwner('Acme Inc.', $user);
    $this->actingAs($user);

    $this->get(route('organisations.create'))->assertRedirect(route('dashboard'));
});

test('a user can create an organisation and becomes its owner', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->post(route('organisations.store'), ['name' => 'Acme Inc.']);

    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('current_organisation_id');

    $organisation = Organisation::sole();
    expect($organisation->name)->toBe('Acme Inc.')
        ->and($organisation->slug)->toBe('acme-inc')
        ->and($organisation->roleOf($user))->toBe(OrganisationRole::Owner);
});

test('the organisation slug is derived from the name and suffixed when it already exists', function () {
    Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $second = Organisation::createWithOwner('Acme Inc.', User::factory()->create());

    expect($second->slug)->toBe('acme-inc-2');
});

test('the organisation name is required', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('organisations.store'), ['name' => ''])
        ->assertSessionHasErrors('name');
});

test('a user who already belongs to an organisation cannot create another one', function () {
    $user = User::factory()->create();
    Organisation::createWithOwner('Acme Inc.', $user);
    $this->actingAs($user);

    $this->post(route('organisations.store'), ['name' => 'Other Org'])->assertForbidden();

    expect(Organisation::count())->toBe(1);
});
