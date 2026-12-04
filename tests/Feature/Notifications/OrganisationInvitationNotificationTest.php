<?php

use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\User;
use App\Notifications\OrganisationInvitationNotification;
use Illuminate\Http\Request;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\URL;

test('the invitation email links to a signed acceptance page', function () {
    $invitation = OrganisationInvitation::factory()->make();
    $invitation->id = 42;
    $invitation->setRelation('organisation', Organisation::factory()->make());
    $invitation->setRelation('invitedBy', User::factory()->make());

    $mail = (new OrganisationInvitationNotification($invitation))->toMail(new AnonymousNotifiable);

    $request = Request::create($mail->actionUrl);

    expect(URL::hasValidSignature($request))->toBeTrue()
        ->and($mail->actionUrl)->toContain('/invitations/42');
});

test('the invitation email is skipped once the invitation is revoked', function () {
    $invitation = OrganisationInvitation::factory()->revoked()->create();

    $notification = new OrganisationInvitationNotification($invitation);

    expect($notification->shouldSend(new AnonymousNotifiable, 'mail'))->toBeFalse();
});

test('the invitation email escapes the organisation and inviter names', function () {
    $invitation = OrganisationInvitation::factory()->make();
    $invitation->id = 42;
    $invitation->setRelation(
        'organisation',
        Organisation::factory()->make(['name' => 'Acme <script>alert("xss")</script>']),
    );
    $invitation->setRelation(
        'invitedBy',
        User::factory()->make(['name' => 'Eve <b>Boss</b>']),
    );

    $mail = (new OrganisationInvitationNotification($invitation))->toMail(new AnonymousNotifiable);

    expect($mail->render()->toHtml())
        ->toContain('&lt;script&gt;')
        ->not->toContain('<script>alert("xss")</script>')
        ->not->toContain('<b>Boss</b>');
});
