<?php

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('members can view the organisation', function (OrganisationRole $role) {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $member = User::factory()->create();
    $organisation->users()->attach($member, ['role' => $role->value]);

    expect(Gate::forUser($member)->allows('view', $organisation))->toBeTrue();
})->with(OrganisationRole::cases());

test('only owners can update organisation settings', function (OrganisationRole $role) {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $member = User::factory()->create();
    $organisation->users()->attach($member, ['role' => $role->value]);

    expect(Gate::forUser($member)->allows('update', $organisation))
        ->toBe($role === OrganisationRole::Owner);
})->with(OrganisationRole::cases());

test('only owners can manage member roles', function (OrganisationRole $role) {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $member = User::factory()->create();
    $organisation->users()->attach($member, ['role' => $role->value]);

    expect(Gate::forUser($member)->allows('manageMembers', $organisation))
        ->toBe($role === OrganisationRole::Owner);
})->with(OrganisationRole::cases());

test('owners and managers can view the team page', function (OrganisationRole $role) {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $member = User::factory()->create();
    $organisation->users()->attach($member, ['role' => $role->value]);

    expect(Gate::forUser($member)->allows('viewTeam', $organisation))
        ->toBe(in_array($role, [OrganisationRole::Owner, OrganisationRole::Manager], true));
})->with(OrganisationRole::cases());

test('users outside the organisation cannot view it', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $stranger = User::factory()->create();

    expect(Gate::forUser($stranger)->allows('view', $organisation))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('update', $organisation))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('manageMembers', $organisation))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('viewTeam', $organisation))->toBeFalse();
});
