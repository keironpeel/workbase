<?php

namespace App\Http\Controllers;

use App\Actions\Organisation\AssignMembershipManager;
use App\Actions\Organisation\RemoveMembership;
use App\Actions\Organisation\UpdateMembershipRole;
use App\Enums\OrganisationRole;
use App\Http\Requests\UpdateTeamMemberManagerRequest;
use App\Http\Requests\UpdateTeamMemberRoleRequest;
use App\Models\Organisation;
use App\Models\OrganisationMembership;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TeamMemberController extends Controller
{
    /**
     * Change a member's role within the current organisation.
     */
    public function updateRole(
        UpdateTeamMemberRoleRequest $request,
        User $user,
        UpdateMembershipRole $updateRole,
    ): RedirectResponse {
        $membership = $this->membershipFor($request, $user);

        Gate::authorize('updateRole', $membership);

        $updateRole->handle(
            $membership,
            OrganisationRole::from((string) $request->validated('role')),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member role updated.')]);

        return back();
    }

    /**
     * Assign or clear a member's team lead within the current organisation.
     */
    public function updateManager(
        UpdateTeamMemberManagerRequest $request,
        User $user,
        AssignMembershipManager $assignManager,
    ): RedirectResponse {
        $membership = $this->membershipFor($request, $user);
        $managerUserId = $request->validated('manager_user_id');
        $manager = null;

        if ($managerUserId !== null) {
            $manager = $this->organisationFor($request)
                ->memberships()
                ->where('user_id', (int) $managerUserId)
                ->firstOrFail();
        }

        Gate::authorize('updateManager', [$membership, $manager]);

        $assignManager->handle($membership, $manager);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team lead updated.')]);

        return back();
    }

    /**
     * Remove a member from the current organisation.
     */
    public function destroy(
        Request $request,
        User $user,
        RemoveMembership $removeMembership,
    ): RedirectResponse {
        $membership = $this->membershipFor($request, $user);

        Gate::authorize('delete', $membership);

        $removeMembership->handle($membership);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed from the organisation.')]);

        return back();
    }

    /**
     * Resolve the target user's membership through the current organisation.
     */
    private function membershipFor(Request $request, User $user): OrganisationMembership
    {
        return $this->organisationFor($request)
            ->memberships()
            ->where('user_id', $user->getKey())
            ->firstOrFail();
    }

    /**
     * Get the authenticated user's current organisation.
     */
    private function organisationFor(Request $request): Organisation
    {
        $organisation = $request->user()?->currentOrganisation();

        abort_if($organisation === null, 404);

        return $organisation;
    }
}
