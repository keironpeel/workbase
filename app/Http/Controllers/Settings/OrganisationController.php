<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\OrganisationUpdateRequest;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrganisationController extends Controller
{
    /**
     * Show the organisation settings page.
     */
    public function edit(Request $request): Response|RedirectResponse
    {
        $organisation = $request->user()->currentOrganisation();

        if ($organisation === null) {
            return redirect()->route('organisations.create');
        }

        return Inertia::render('settings/Organisation', [
            'organisation' => $organisation->only(['id', 'name', 'slug']),
            'members' => $this->membersPayload($organisation),
            'canManageMembers' => Gate::forUser($request->user())->allows('manageMembers', $organisation),
        ]);
    }

    /**
     * Update the current organisation's settings.
     */
    public function update(OrganisationUpdateRequest $request): RedirectResponse
    {
        $organisation = $request->user()->currentOrganisation();
        $organisation->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation updated.')]);

        return back();
    }

    /**
     * Get the members of the organisation, with each member's role.
     *
     * @return array<int, array{id: int, name: string, email: string, role: string}>
     */
    private function membersPayload(Organisation $organisation): array
    {
        return $organisation->users()
            ->orderBy('organisation_user.id')
            ->get()
            ->map(fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'role' => (string) $member->getRelation('pivot')->getAttribute('role'),
            ])
            ->all();
    }
}
