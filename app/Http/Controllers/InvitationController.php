<?php

namespace App\Http\Controllers;

use App\Actions\Organisation\AcceptOrganisationInvitation;
use App\Actions\Organisation\DeclineOrganisationInvitation;
use App\Models\OrganisationInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    /**
     * Show the invitation.
     *
     * Guests can preview the invitation so they know which email address to
     * register with. Responding still requires signing in as that address.
     */
    public function show(Request $request, OrganisationInvitation $invitation): Response
    {
        abort_if($invitation->revoked_at !== null, 404);

        $user = $request->user();
        $canRespond = $user instanceof User && $invitation->isFor($user);

        if ($user instanceof User) {
            abort_unless($canRespond, 403);
        } else {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        $invitation->loadMissing(['organisation:id,name', 'invitedBy:id,name']);

        return Inertia::render('invitations/Show', [
            'invitation' => [
                'id' => $invitation->getKey(),
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'organisation' => $invitation->organisation->name,
                'invited_by' => $invitation->invitedBy?->name,
                'expires_at' => $invitation->expires_at->toFormattedDateString(),
                'is_pending' => $invitation->isPending(),
                'is_accepted' => $invitation->accepted_at !== null,
                'is_declined' => $invitation->declined_at !== null,
                'is_expired' => $invitation->expires_at->isPast(),
                'can_respond' => $canRespond,
                'accept_url' => $canRespond && $invitation->isPending()
                    ? $this->signedActionUrl('invitations.accept', $invitation)
                    : null,
                'decline_url' => $canRespond && $invitation->isPending()
                    ? $this->signedActionUrl('invitations.decline', $invitation)
                    : null,
            ],
        ]);
    }

    /**
     * Accept the invitation and switch the user into the new organisation.
     */
    public function accept(
        Request $request,
        OrganisationInvitation $invitation,
        AcceptOrganisationInvitation $accept,
    ): RedirectResponse {
        $user = $this->authorisedUser($request, $invitation);

        $membership = $accept->handle($invitation, $user);

        $request->session()->put('current_organisation_id', $membership->organisation_id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('You have joined :organisation.', [
                'organisation' => $membership->organisation->name,
            ]),
        ]);

        return redirect()->route('dashboard');
    }

    /**
     * Decline the invitation.
     */
    public function decline(
        Request $request,
        OrganisationInvitation $invitation,
        DeclineOrganisationInvitation $decline,
    ): RedirectResponse {
        $this->authorisedUser($request, $invitation);

        $decline->handle($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation declined.')]);

        return redirect()->route('dashboard');
    }

    /**
     * Ensure the authenticated user's email address matches the invitation.
     */
    private function authorisedUser(Request $request, OrganisationInvitation $invitation): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);
        abort_unless($invitation->isFor($user), 403);

        return $user;
    }

    /**
     * Build a signed URL for a state-changing invitation action.
     *
     * Possession of a valid signature is what proves the user received the
     * invitation email. Expiry is enforced by the action against the
     * invitation itself, so the signature does not need its own lifetime.
     */
    private function signedActionUrl(string $route, OrganisationInvitation $invitation): string
    {
        return URL::signedRoute($route, ['invitation' => $invitation->getKey()]);
    }
}
