<?php

namespace App\Actions\Organisation;

use App\Enums\OrganisationRole;
use App\Models\OrganisationMembership;
use Illuminate\Validation\ValidationException;

class AssignMembershipManager
{
    /**
     * Assign or clear the team lead for an employee membership.
     */
    public function handle(OrganisationMembership $membership, ?OrganisationMembership $manager): void
    {
        if ($membership->role !== OrganisationRole::Employee) {
            throw ValidationException::withMessages([
                'manager_user_id' => __('Only employees can be assigned to a team.'),
            ]);
        }

        if ($manager !== null) {
            if ($manager->organisation_id !== $membership->organisation_id) {
                throw ValidationException::withMessages([
                    'manager_user_id' => __('The selected team lead must belong to this organisation.'),
                ]);
            }

            if (! $manager->canLeadTeam()) {
                throw ValidationException::withMessages([
                    'manager_user_id' => __('The selected team lead must be a manager or owner.'),
                ]);
            }
        }

        $membership->manager_membership_id = $manager?->getKey();
        $membership->save();
    }
}
