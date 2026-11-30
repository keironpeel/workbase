<?php

namespace App\Http\Controllers;

use App\Http\Requests\Organisation\StoreOrganisationRequest;
use App\Models\Organisation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrganisationController extends Controller
{
    /**
     * Show the organisation creation page for users without an organisation.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->currentOrganisation() !== null) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('organisations/Create');
    }

    /**
     * Create a new organisation with the current user as its owner.
     */
    public function store(StoreOrganisationRequest $request): RedirectResponse
    {
        $organisation = Organisation::createWithOwner(
            $request->validated('name'),
            $request->user(),
        );

        $request->session()->put('current_organisation_id', $organisation->getKey());
        $request->user()->setCurrentOrganisation($organisation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Organisation created.')]);

        return redirect()->route('dashboard');
    }
}
