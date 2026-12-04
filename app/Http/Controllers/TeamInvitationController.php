<?php

namespace App\Http\Controllers;

use App\Actions\Organisation\InviteOrganisationMember;
use App\Actions\Organisation\ResendOrganisationInvitation;
use App\Actions\Organisation\RevokeOrganisationInvitation;
use App\Enums\OrganisationRole;
use App\Http\Requests\StoreTeamInvitationRequest;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TeamInvitationController extends Controller
{
    /**
     * Invite an email address to join the current organisation.
     */
    public function store(
        StoreTeamInvitationRequest $request,
        InviteOrganisationMember $invite,
    ): RedirectResponse {
        $actor = $this->actor($request);
        $organisation = $this->organisationFor($actor);

        $invite->handle(
            $organisation,
            (string) $request->validated('email'),
            OrganisationRole::from((string) $request->validated('role')),
            $actor,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return back();
    }

    /**
     * Send the invitation again with a fresh expiry.
     */
    public function resend(
        Request $request,
        OrganisationInvitation $invitation,
        ResendOrganisationInvitation $resend,
    ): RedirectResponse {
        $actor = $this->authoriseInvitation($request, $invitation);

        abort_unless($invitation->isOpen(), 404);

        $resend->handle($invitation, $actor);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation resent.')]);

        return back();
    }

    /**
     * Revoke a pending invitation.
     */
    public function destroy(
        Request $request,
        OrganisationInvitation $invitation,
        RevokeOrganisationInvitation $revoke,
    ): RedirectResponse {
        $this->authoriseInvitation($request, $invitation);

        abort_unless($invitation->isOpen(), 404);

        $revoke->handle($invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation revoked.')]);

        return back();
    }

    /**
     * Resolve the invitation within the actor's current organisation and
     * authorise its management.
     *
     * Another organisation's invitation returns 404 so its existence is not
     * confirmed.
     */
    private function authoriseInvitation(Request $request, OrganisationInvitation $invitation): User
    {
        $actor = $this->actor($request);
        $organisation = $this->organisationFor($actor);

        abort_unless($invitation->organisation_id === $organisation->getKey(), 404);

        Gate::authorize('manageMembers', $organisation);

        return $actor;
    }

    /**
     * Get the authenticated user.
     */
    private function actor(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * Get the authenticated user's current organisation.
     */
    private function organisationFor(User $actor): Organisation
    {
        $organisation = $actor->currentOrganisation();

        abort_if($organisation === null, 404);

        return $organisation;
    }
}
