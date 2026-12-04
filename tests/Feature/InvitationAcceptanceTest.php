<?php

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

function signedInvitationUrl(OrganisationInvitation $invitation, ?DateTimeInterface $expiresAt = null): string
{
    return URL::temporarySignedRoute(
        'invitations.show',
        $expiresAt ?? $invitation->expires_at,
        ['invitation' => $invitation->getKey()],
    );
}

function signedInvitationActionUrl(OrganisationInvitation $invitation, string $action): string
{
    return URL::signedRoute($action, ['invitation' => $invitation->getKey()]);
}

test('guests can preview the invitation and are returned to it after signing in', function () {
    $invitation = OrganisationInvitation::factory()->create(['email' => 'sara@example.com']);
    $url = signedInvitationUrl($invitation);

    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('invitations/Show')
            ->where('invitation.email', 'sara@example.com')
            ->where('invitation.can_respond', false)
            ->where('invitation.accept_url', null)
            ->where('invitation.decline_url', null));

    expect(session('url.intended'))->toBe($url);
});

test('guests cannot accept an invitation', function () {
    $invitation = OrganisationInvitation::factory()->create(['email' => 'sara@example.com']);

    $this->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertRedirect(route('login'));

    expect($invitation->fresh()->accepted_at)->toBeNull();
});

test('the invited user can view the invitation', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->manager()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->get(signedInvitationUrl($invitation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('invitations/Show')
            ->where('invitation.email', 'sara@example.com')
            ->where('invitation.role', 'manager')
            ->where('invitation.organisation', 'Acme Inc.')
            ->where('invitation.is_pending', true)
            ->where('invitation.is_accepted', false)
            ->where('invitation.is_declined', false)
            ->where('invitation.is_expired', false)
            ->where('invitation.can_respond', true)
            ->where('invitation.accept_url', URL::signedRoute('invitations.accept', ['invitation' => $invitation->getKey()]))
            ->where('invitation.decline_url', URL::signedRoute('invitations.decline', ['invitation' => $invitation->getKey()])));
});

test('an accepted invitation still renders for the invited user', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->accepted()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->get(signedInvitationUrl($invitation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('invitation.is_pending', false)
            ->where('invitation.is_accepted', true)
            ->where('invitation.is_expired', false)
            ->where('invitation.accept_url', null)
            ->where('invitation.decline_url', null));
});

test('a declined invitation still renders for the invited user', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->declined()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->get(signedInvitationUrl($invitation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('invitation.is_pending', false)
            ->where('invitation.is_declined', true)
            ->where('invitation.can_respond', true)
            ->where('invitation.accept_url', null)
            ->where('invitation.decline_url', null));
});

test('a user whose email does not match the invitation cannot view it', function () {
    $invitation = OrganisationInvitation::factory()->create(['email' => 'sara@example.com']);
    $this->actingAs(User::factory()->create(['email' => 'someone@example.com']));

    $this->get(signedInvitationUrl($invitation))->assertForbidden();
});

test('an expired invitation link is rejected', function () {
    $invitation = OrganisationInvitation::factory()->create(['email' => 'sara@example.com']);
    $user = User::factory()->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->get(signedInvitationUrl($invitation, now()->subMinute()))
        ->assertForbidden();
});

test('a user can accept an invitation and join the organisation', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->manager()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('current_organisation_id', $organisation->getKey());

    $membership = $organisation->memberships()
        ->where('user_id', $user->getKey())
        ->sole();

    expect($membership->role)->toBe(OrganisationRole::Manager)
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('accepting an invitation verifies an unverified account', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->unverified()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('accepting an invitation twice does not duplicate the membership', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);
    $this->actingAs($user);

    $this->post(signedInvitationActionUrl($invitation, 'invitations.accept'))->assertRedirect(route('dashboard'));
    $this->post(signedInvitationActionUrl($invitation, 'invitations.accept'))->assertRedirect(route('dashboard'));

    expect($organisation->memberships()->where('user_id', $user->getKey())->count())->toBe(1);
});

test('an acceptance request without a valid signature is rejected', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(route('invitations.accept', $invitation))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('invitations.decline', $invitation))
        ->assertForbidden();

    expect($organisation->memberships()->where('user_id', $user->getKey())->exists())->toBeFalse()
        ->and($invitation->fresh()->declined_at)->toBeNull();
});

test('a tampered acceptance signature is rejected', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);

    $url = signedInvitationActionUrl($invitation, 'invitations.accept');
    $tampered = str_replace('signature=', 'signature=0', $url);

    $this->actingAs($user)
        ->post($tampered)
        ->assertForbidden();
});

test('an invitation can be accepted when the email differs only by case', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'Sara@Example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertRedirect(route('dashboard'));

    expect($organisation->memberships()->where('user_id', $user->getKey())->exists())->toBeTrue();
});

test('accepting an invitation when already a member keeps the existing role', function () {
    [$organisation, $owner] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->employee()
        ->create(['email' => $owner->email]);

    $this->actingAs($owner)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertRedirect(route('dashboard'));

    expect($organisation->memberships()->where('user_id', $owner->getKey())->sole()->role)
        ->toBe(OrganisationRole::Owner)
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();
});

test('a user with another email cannot accept the invitation', function () {
    [$organisation] = organisationWithOwner();
    $member = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);

    $this->actingAs(User::factory()->create(['email' => 'someone@example.com']))
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertForbidden();

    expect($organisation->memberships()->where('user_id', $member->getKey())->exists())->toBeFalse();
});

test('an expired invitation cannot be accepted', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->expired()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertSessionHasErrors('invitation');

    expect($organisation->memberships()->where('user_id', $user->getKey())->exists())->toBeFalse()
        ->and($invitation->fresh()->accepted_at)->toBeNull();
});

test('a declined invitation cannot be accepted', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->declined()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertSessionHasErrors('invitation');

    expect($organisation->memberships()->where('user_id', $user->getKey())->exists())->toBeFalse();
});

test('a revoked invitation cannot be viewed or accepted', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->revoked()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->get(signedInvitationUrl($invitation))
        ->assertNotFound();

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertSessionHasErrors('invitation');

    expect($organisation->memberships()->where('user_id', $user->getKey())->exists())->toBeFalse()
        ->and($invitation->fresh()->revoked_at)->not->toBeNull();
});

test('a deleted invitation cannot be accepted', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);
    $invitation->delete();

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertNotFound();
});

test('an accepted invitation without a membership cannot be accepted again', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->accepted()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertSessionHasErrors('invitation');

    expect($organisation->memberships()->where('user_id', $user->getKey())->exists())->toBeFalse();
});

test('accepting an invitation switches the current organisation', function () {
    $user = User::factory()->create(['email' => 'sara@example.com']);
    Organisation::createWithOwner('Sara Studio', $user);

    [$invitedOrganisation] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($invitedOrganisation)
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.accept'))
        ->assertSessionHas('current_organisation_id', $invitedOrganisation->getKey());

    expect($user->memberships()->count())->toBe(2);
});

test('a user can decline an invitation', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.decline'))
        ->assertRedirect(route('dashboard'));

    expect($invitation->fresh()->declined_at)->not->toBeNull()
        ->and($organisation->memberships()->where('user_id', $user->getKey())->exists())->toBeFalse();
});

test('a user with another email cannot decline the invitation', function () {
    [$organisation] = organisationWithOwner();
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->create(['email' => 'sara@example.com']);

    $this->actingAs(User::factory()->create(['email' => 'someone@example.com']))
        ->post(signedInvitationActionUrl($invitation, 'invitations.decline'))
        ->assertForbidden();

    expect($invitation->fresh()->declined_at)->toBeNull();
});

test('an expired invitation cannot be declined', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->expired()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.decline'))
        ->assertSessionHasErrors('invitation');

    expect($invitation->fresh()->declined_at)->toBeNull();
});

test('a declined invitation cannot be declined again', function () {
    [$organisation] = organisationWithOwner();
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $invitation = OrganisationInvitation::factory()
        ->for($organisation)
        ->declined()
        ->create(['email' => 'sara@example.com']);

    $this->actingAs($user)
        ->post(signedInvitationActionUrl($invitation, 'invitations.decline'))
        ->assertSessionHasErrors('invitation');
});
