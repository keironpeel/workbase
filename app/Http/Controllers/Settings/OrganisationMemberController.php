<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\OrganisationMemberUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class OrganisationMemberController extends Controller
{
    /**
     * Update a member's role within the current organisation.
     *
     * The member is resolved through the organisation's membership, so
     * identifiers belonging to other organisations return a 404.
     */
    public function update(OrganisationMemberUpdateRequest $request, User $user): RedirectResponse
    {
        $organisation = $request->user()->currentOrganisation();

        $member = $organisation->users()
            ->whereKey($user->getKey())
            ->firstOrFail();

        $organisation->users()->updateExistingPivot($member, [
            'role' => $request->validated('role'),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member role updated.')]);

        return back();
    }
}
