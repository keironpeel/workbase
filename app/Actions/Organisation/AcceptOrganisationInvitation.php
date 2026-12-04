<?php

namespace App\Actions\Organisation;

use App\Models\OrganisationInvitation;
use App\Models\OrganisationMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptOrganisationInvitation
{
    /**
     * Accept the invitation and create the user's membership.
     *
     * The invitation link proves the user controls the invited email address,
     * so an unverified account is verified as part of acceptance.
     */
    public function handle(OrganisationInvitation $invitation, User $user): OrganisationMembership
    {
        return DB::transaction(function () use ($invitation, $user): OrganisationMembership {
            $locked = OrganisationInvitation::query()
                ->whereKey($invitation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->accepted_at !== null) {
                $membership = OrganisationMembership::query()
                    ->where('organisation_id', $locked->organisation_id)
                    ->where('user_id', $user->getKey())
                    ->first();

                // A repeated submission, or a second tab, is treated as success
                // as long as the user is still a member.
                if ($membership !== null) {
                    return $membership;
                }
            }

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'invitation' => __('This invitation is no longer valid.'),
                ]);
            }

            $membership = OrganisationMembership::firstOrCreate(
                [
                    'organisation_id' => $locked->organisation_id,
                    'user_id' => $user->getKey(),
                ],
                [
                    'role' => $locked->role,
                ],
            );

            $locked->forceFill([
                'accepted_at' => now(),
                'declined_at' => null,
            ])->save();

            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $membership;
        });
    }
}
