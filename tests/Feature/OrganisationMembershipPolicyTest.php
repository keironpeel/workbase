<?php

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('only owners can change member roles', function (OrganisationRole $role) {
    $owner = User::factory()->create();
    $organisation = Organisation::createWithOwner('Acme Inc.', $owner);
    $actor = $role === OrganisationRole::Owner
        ? organisationOwnerMembership($organisation)
        : addOrganisationMember($organisation, $role);
    $target = addOrganisationMember($organisation, OrganisationRole::Employee);

    expect(Gate::forUser($actor->user)->allows('updateRole', $target))
        ->toBe($role === OrganisationRole::Owner);
})->with(OrganisationRole::cases());

test('a user cannot change their own role', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $membership = organisationOwnerMembership($organisation);

    expect(Gate::forUser($membership->user)->allows('updateRole', $membership))->toBeFalse();
});

test('an owner from another organisation cannot change member roles', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $target = addOrganisationMember($organisation, OrganisationRole::Employee);
    $otherOwner = User::factory()->create();
    Organisation::createWithOwner('Other Org', $otherOwner);

    expect(Gate::forUser($otherOwner)->allows('updateRole', $target))->toBeFalse();
});

test('owners can assign any employee to any lead or leave them unassigned', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::createWithOwner('Acme Inc.', $owner);
    $actor = organisationOwnerMembership($organisation)->user;
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);

    expect(Gate::forUser($actor)->allows('updateManager', [$employee, $manager]))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('updateManager', [$employee, organisationOwnerMembership($organisation)]))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('updateManager', [$employee, null]))->toBeTrue();
});

test('team leads can only be assigned to employees', function (OrganisationRole $role) {
    $owner = User::factory()->create();
    $organisation = Organisation::createWithOwner('Acme Inc.', $owner);
    $actor = organisationOwnerMembership($organisation)->user;
    $target = addOrganisationMember($organisation, $role);
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);

    expect(Gate::forUser($actor)->allows('updateManager', [$target, $manager]))->toBeFalse();
})->with([
    OrganisationRole::Owner,
    OrganisationRole::Manager,
]);

test('a manager can claim unassigned employees and release their own reports', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $actorMembership = addOrganisationMember($organisation, OrganisationRole::Manager);
    $actor = $actorMembership->user;
    $otherManager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $unassigned = addOrganisationMember($organisation, OrganisationRole::Employee);
    $ownReport = addOrganisationMember($organisation, OrganisationRole::Employee, $actorMembership);
    $otherReport = addOrganisationMember($organisation, OrganisationRole::Employee, $otherManager);

    expect(Gate::forUser($actor)->allows('updateManager', [$unassigned, $actorMembership]))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('updateManager', [$unassigned, null]))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('updateManager', [$unassigned, $otherManager]))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('updateManager', [$ownReport, $actorMembership]))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('updateManager', [$ownReport, null]))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('updateManager', [$ownReport, $otherManager]))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('updateManager', [$otherReport, $actorMembership]))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('updateManager', [$otherReport, null]))->toBeFalse();
});

test('a manager cannot assign an employee as a team lead', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $actor = addOrganisationMember($organisation, OrganisationRole::Manager)->user;
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $otherEmployee = addOrganisationMember($organisation, OrganisationRole::Employee);

    expect(Gate::forUser($actor)->allows('updateManager', [$employee, $otherEmployee]))->toBeFalse();
});

test('employees and non-members cannot assign team leads', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $actor = $employee->user;
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $stranger = User::factory()->create();

    expect(Gate::forUser($actor)->allows('updateManager', [$employee, $manager]))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('updateManager', [$employee, $manager]))->toBeFalse();
});

test('an owner can remove employees, managers and other owners', function (OrganisationRole $role) {
    $owner = User::factory()->create();
    $organisation = Organisation::createWithOwner('Acme Inc.', $owner);
    $target = addOrganisationMember($organisation, $role);

    expect(Gate::forUser($owner)->allows('delete', $target))->toBeTrue();
})->with([
    OrganisationRole::Owner,
    OrganisationRole::Manager,
    OrganisationRole::Employee,
]);

test('an owner cannot remove themselves', function () {
    $owner = User::factory()->create();
    $organisation = Organisation::createWithOwner('Acme Inc.', $owner);

    expect(Gate::forUser($owner)->allows('delete', organisationOwnerMembership($organisation)))->toBeFalse();
});

test('a manager can remove only employees in their own team', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $actorMembership = addOrganisationMember($organisation, OrganisationRole::Manager);
    $actor = $actorMembership->user;
    $otherManager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $ownReport = addOrganisationMember($organisation, OrganisationRole::Employee, $actorMembership);
    $unassigned = addOrganisationMember($organisation, OrganisationRole::Employee);
    $otherReport = addOrganisationMember($organisation, OrganisationRole::Employee, $otherManager);
    $managerTarget = addOrganisationMember($organisation, OrganisationRole::Manager);
    $ownerTarget = addOrganisationMember($organisation, OrganisationRole::Owner);

    expect(Gate::forUser($actor)->allows('delete', $ownReport))->toBeTrue()
        ->and(Gate::forUser($actor)->allows('delete', $unassigned))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('delete', $otherReport))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('delete', $managerTarget))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('delete', $ownerTarget))->toBeFalse()
        ->and(Gate::forUser($actor)->allows('delete', $actorMembership))->toBeFalse();
});

test('employees and non-members cannot remove members', function () {
    $organisation = Organisation::createWithOwner('Acme Inc.', User::factory()->create());
    $employee = addOrganisationMember($organisation, OrganisationRole::Employee);
    $target = addOrganisationMember($organisation, OrganisationRole::Employee);
    $stranger = User::factory()->create();

    expect(Gate::forUser($employee->user)->allows('delete', $target))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('delete', $target))->toBeFalse();
});

test('a member of another organisation cannot be removed', function () {
    $owner = User::factory()->create();
    Organisation::createWithOwner('Acme Inc.', $owner);
    $otherOrganisation = Organisation::createWithOwner('Other Org', User::factory()->create());
    $target = addOrganisationMember($otherOrganisation, OrganisationRole::Employee);

    expect(Gate::forUser($owner)->allows('delete', $target))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('updateRole', $target))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('updateManager', [$target, null]))->toBeFalse();
});
