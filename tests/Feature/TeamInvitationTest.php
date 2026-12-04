<?php

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\User;
use App\Notifications\OrganisationInvitationNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

test('guests are redirected to the login page', function () {
    $this->post(route('team.invitations.store'))->assertRedirect(route('login'));
    $this->post(route('team.invitations.resend', 1))->assertRedirect(route('login'));
    $this->delete(route('team.invitations.destroy', 1))->assertRedirect(route('login'));
});

test('users without an organisation are redirected to the creation page', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('team.invitations.store'), [
        'email' => 'sara@example.com',
        'role' => 'employee',
    ])->assertRedirect(route('organisations.create'));
});

test('an owner can invite a person with the given role', function (OrganisationRole $role) {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [
        'email' => 'Sara@Example.com',
        'role' => $role->value,
    ])->assertRedirect();

    $invitation = OrganisationInvitation::sole();

    expect($invitation->email)->toBe('sara@example.com')
        ->and($invitation->role)->toBe($role)
        ->and($invitation->organisation_id)->toBe($organisation->getKey())
        ->and($invitation->invited_by_user_id)->toBe($owner->getKey())
        ->and($invitation->accepted_at)->toBeNull()
        ->and($invitation->declined_at)->toBeNull()
        ->and($invitation->expires_at->between(now()->addDays(6), now()->addDays(8)))->toBeTrue();

    Notification::assertSentOnDemand(
        OrganisationInvitationNotification::class,
        function (
            OrganisationInvitationNotification $notification,
            array $channels,
            AnonymousNotifiable $notifiable,
        ) use ($invitation): bool {
            return $notifiable->routes['mail'] === 'sara@example.com'
                && $notification->invitation->is($invitation);
        },
    );
})->with(OrganisationRole::cases());

test('managers cannot invite members', function () {
    Notification::fake();

    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager)->user;
    $this->actingAs($manager);

    $this->post(route('team.invitations.store'), [
        'email' => 'sara@example.com',
        'role' => 'employee',
    ])->assertForbidden();

    expect(OrganisationInvitation::count())->toBe(0);
    Notification::assertNothingSent();
});

test('an invitation requires an email address and role', function () {
    [$organisation, $owner] = organisationWithOwner();
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [])
        ->assertSessionHasErrors(['email', 'role']);

    expect(OrganisationInvitation::count())->toBe(0);
});

test('an invitation rejects invalid input', function (array $payload, string $field) {
    [$organisation, $owner] = organisationWithOwner();
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), $payload)
        ->assertSessionHasErrors($field);

    expect(OrganisationInvitation::count())->toBe(0);
})->with([
    'invalid email' => [['email' => 'not-an-email', 'role' => 'employee'], 'email'],
    'invalid role' => [['email' => 'sara@example.com', 'role' => 'admin'], 'role'],
]);

test('an existing member cannot be invited again', function () {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $member = addOrganisationMember($organisation, OrganisationRole::Employee);
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [
        'email' => $member->user->email,
        'role' => 'manager',
    ])->assertSessionHasErrors('email');

    expect(OrganisationInvitation::count())->toBe(0)
        ->and($member->fresh()->role)->toBe(OrganisationRole::Employee);
    Notification::assertNothingSent();
});

test('an owner cannot invite their own email address', function () {
    [$organisation, $owner] = organisationWithOwner();
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [
        'email' => $owner->email,
        'role' => 'owner',
    ])->assertSessionHasErrors('email');

    expect(OrganisationInvitation::count())->toBe(0);
});

test('a pending invitation cannot be duplicated', function () {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [
        'email' => 'sara@example.com',
        'role' => 'manager',
    ])->assertSessionHasErrors('email');

    expect(OrganisationInvitation::count())->toBe(1)
        ->and($invitation->fresh()->role)->toBe(OrganisationRole::Employee);
    Notification::assertNothingSent();
});

test('inviting a removed member reuses their accepted invitation', function () {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $member = addOrganisationMember($organisation, OrganisationRole::Employee);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->accepted()
        ->create(['email' => $member->user->email]);
    $member->delete();
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [
        'email' => $member->user->email,
        'role' => 'manager',
    ])->assertRedirect();

    $invitation->refresh();

    expect(OrganisationInvitation::count())->toBe(1)
        ->and($invitation->accepted_at)->toBeNull()
        ->and($invitation->declined_at)->toBeNull()
        ->and($invitation->role)->toBe(OrganisationRole::Manager);

    Notification::assertSentOnDemand(OrganisationInvitationNotification::class);
});

test('inviting an email address normalises case and surrounding whitespace', function () {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [
        'email' => '  Sara@Example.COM  ',
        'role' => 'employee',
    ])->assertRedirect();

    expect(OrganisationInvitation::sole()->email)->toBe('sara@example.com');
});

test('inviting a declined email address reuses the invitation', function () {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->declined()
        ->create(['email' => 'sara@example.com']);
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [
        'email' => 'sara@example.com',
        'role' => 'manager',
    ])->assertRedirect();

    $invitation->refresh();

    expect(OrganisationInvitation::count())->toBe(1)
        ->and($invitation->declined_at)->toBeNull()
        ->and($invitation->accepted_at)->toBeNull()
        ->and($invitation->role)->toBe(OrganisationRole::Manager)
        ->and($invitation->expires_at->isFuture())->toBeTrue();

    Notification::assertSentOnDemand(OrganisationInvitationNotification::class);
});

test('an owner can revoke a pending invitation', function () {
    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()->for($organisation)->create();
    $this->actingAs($owner);

    $this->delete(route('team.invitations.destroy', $invitation))
        ->assertRedirect();

    expect($invitation->fresh()->revoked_at)->not->toBeNull()
        ->and($invitation->fresh()->isOpen())->toBeFalse();
});

test('a manager cannot revoke an invitation', function () {
    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager)->user;
    $invitation = OrganisationInvitation::factory()->for($organisation)->create();
    $this->actingAs($manager);

    $this->delete(route('team.invitations.destroy', $invitation))
        ->assertForbidden();

    expect(OrganisationInvitation::count())->toBe(1);
});

test('another organisation cannot revoke an invitation', function () {
    [$firstOrganisation] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()->for($firstOrganisation)->create();

    $secondOrganisation = Organisation::createWithOwner('Other Org', User::factory()->create());
    $this->actingAs(organisationOwnerMembership($secondOrganisation)->user);

    $this->delete(route('team.invitations.destroy', $invitation))
        ->assertNotFound();

    expect(OrganisationInvitation::count())->toBe(1);
});

test('an accepted or declined invitation cannot be revoked', function () {
    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->accepted()
        ->create();
    $this->actingAs($owner);

    $this->delete(route('team.invitations.destroy', $invitation))
        ->assertNotFound();

    expect(OrganisationInvitation::count())->toBe(1);
});

test('an owner can resend an invitation and extend its expiry', function () {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['expires_at' => now()->addDay()]);
    $this->actingAs($owner);

    $this->post(route('team.invitations.resend', $invitation))
        ->assertRedirect();

    expect($invitation->fresh()->expires_at->greaterThan(now()->addDays(6)))->toBeTrue()
        ->and($invitation->fresh()->invited_by_user_id)->toBe($owner->getKey());

    Notification::assertSentOnDemand(
        OrganisationInvitationNotification::class,
        fn (OrganisationInvitationNotification $notification): bool => $notification->invitation->is($invitation),
    );
});

test('a manager cannot resend an invitation', function () {
    Notification::fake();

    [$organisation] = organisationWithOwner();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager)->user;
    $invitation = OrganisationInvitation::factory()->for($organisation)->create();
    $this->actingAs($manager);

    $this->post(route('team.invitations.resend', $invitation))
        ->assertForbidden();

    Notification::assertNothingSent();
});

test('inviting a revoked email address reuses the invitation', function () {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->revoked()
        ->create(['email' => 'sara@example.com']);
    $this->actingAs($owner);

    $this->post(route('team.invitations.store'), [
        'email' => 'sara@example.com',
        'role' => 'manager',
    ])->assertRedirect();

    $invitation->refresh();

    expect(OrganisationInvitation::count())->toBe(1)
        ->and($invitation->revoked_at)->toBeNull()
        ->and($invitation->role)->toBe(OrganisationRole::Manager);

    Notification::assertSentOnDemand(OrganisationInvitationNotification::class);
});

test('an expired invitation can be resent', function () {
    Notification::fake();

    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->expired()
        ->create();
    $this->actingAs($owner);

    $this->post(route('team.invitations.resend', $invitation))
        ->assertRedirect();

    expect($invitation->fresh()->expires_at->isFuture())->toBeTrue();
    Notification::assertSentOnDemand(OrganisationInvitationNotification::class);
});

test('an accepted invitation cannot be resent', function () {
    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->accepted()
        ->create();
    $this->actingAs($owner);

    $this->post(route('team.invitations.resend', $invitation))
        ->assertNotFound();
});

test('another organisation cannot resend an invitation', function () {
    [$firstOrganisation] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()->for($firstOrganisation)->create();

    $secondOrganisation = Organisation::createWithOwner('Other Org', User::factory()->create());
    $this->actingAs(organisationOwnerMembership($secondOrganisation)->user);

    $this->post(route('team.invitations.resend', $invitation))
        ->assertNotFound();
});

test('the team page lists the open invitations for owners', function () {
    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->manager()
        ->invitedBy($owner)
        ->create([
            'email' => 'sara@example.com',
            'expires_at' => now()->addDays(3),
        ]);

    OrganisationInvitation::factory()->for($organisation)->accepted()->create();
    OrganisationInvitation::factory()->for($organisation)->declined()->create();

    $this->actingAs($owner);

    $this->get(route('team.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('team/Index')
            ->has('invitations', 1)
            ->where('invitations.0.id', $invitation->getKey())
            ->where('invitations.0.email', 'sara@example.com')
            ->where('invitations.0.role', 'manager')
            ->where('invitations.0.invited_by', $owner->name)
            ->where('invitations.0.is_expired', false));
});

test('the team page does not list revoked invitations', function () {
    [$organisation, $owner] = organisationWithOwner();
    OrganisationInvitation::factory()
        ->for($organisation)
        ->revoked()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($owner);

    $this->get(route('team.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invitations', 0));
});

test('the team page lists expired invitations so they can be resent', function () {
    [$organisation, $owner] = organisationWithOwner();
    OrganisationInvitation::factory()
        ->for($organisation)
        ->expired()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($owner);

    $this->get(route('team.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invitations', 1)
            ->where('invitations.0.is_expired', true));
});

test('the team page only lists invitations for the current organisation', function () {
    [$firstOrganisation, $owner] = organisationWithOwner();
    $firstInvitation = OrganisationInvitation::factory()
        ->for($firstOrganisation)
        ->create(['email' => 'first@example.com']);

    $secondOrganisation = Organisation::createWithOwner('Other Org', User::factory()->create());
    OrganisationInvitation::factory()
        ->for($secondOrganisation)
        ->create(['email' => 'second@example.com']);

    $this->actingAs($owner);

    $this->get(route('team.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invitations', 1)
            ->where('invitations.0.id', $firstInvitation->getKey())
            ->where('invitations.0.email', 'first@example.com'));
});

test('managers do not receive the invitation list', function () {
    [$organisation] = organisationWithOwner();
    OrganisationInvitation::factory()->for($organisation)->create();
    $manager = addOrganisationMember($organisation, OrganisationRole::Manager);
    $this->actingAs($manager->user);

    $this->get(route('team.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invitations', 0));
});
