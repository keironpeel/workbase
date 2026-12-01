<?php

namespace App\Http\Controllers\Settings;

use App\Enums\OrganisationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     *
     * The user may not leave an organisation without an owner. Ownership rows
     * are locked in a stable order so two owners deleting their accounts at the
     * same time cannot both pass the check.
     *
     * @throws ValidationException
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($user): void {
            $ownedOrganisationIds = $user->memberships()
                ->where('role', OrganisationRole::Owner->value)
                ->orderBy('organisation_id')
                ->pluck('organisation_id');

            foreach ($ownedOrganisationIds as $organisationId) {
                Organisation::query()->whereKey($organisationId)->lockForUpdate()->firstOrFail();
            }

            $ownedMemberships = $user->memberships()
                ->where('role', OrganisationRole::Owner->value)
                ->get();

            foreach ($ownedMemberships as $membership) {
                if (! $membership->organisationHasAnotherOwner()) {
                    throw ValidationException::withMessages([
                        'password' => __('You cannot delete your account while you are the last owner of an organisation. Promote another member to owner first.'),
                    ]);
                }
            }

            Auth::logout();

            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
