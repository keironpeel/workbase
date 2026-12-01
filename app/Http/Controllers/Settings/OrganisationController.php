<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\OrganisationUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return Inertia::render('settings/Organisation');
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
}
