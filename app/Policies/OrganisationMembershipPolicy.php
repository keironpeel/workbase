<?php

namespace App\Policies;

use App\Enums\OrganisationRole;
use App\Models\OrganisationMembership;
use App\Models\User;

class OrganisationMembershipPolicy
{
    /**
     * Determine whether the user can change a member's role.
     *
     * Role changes are restricted to owners, and nobody may change their own
     * role: an owner who stepped down could otherwise lose access to the team
     * page and land on a forbidden response.
     */
    public function updateRole(User $user, OrganisationMembership $membership): bool
    {
        if ($user->getKey() === $membership->user_id) {
            return false;
        }

        return $user->membershipIn($membership->organisation_id)?->role === OrganisationRole::Owner;
    }

    /**
     * Determine whether the user can assign the membership's team lead.
     *
     * Owners may assign any employee to any manager or owner. Managers may
     * claim unassigned employees for themselves, keep their own reports, and
     * release those reports back to the unassigned pool.
     */
    public function updateManager(
        User $user,
        OrganisationMembership $membership,
        ?OrganisationMembership $manager = null,
    ): bool {
        if ($membership->role !== OrganisationRole::Employee) {
            return false;
        }

        $actorMembership = $user->membershipIn($membership->organisation_id);

        if ($actorMembership === null) {
            return false;
        }

        if ($manager !== null) {
            if ($manager->organisation_id !== $membership->organisation_id) {
                return false;
            }

            if (! $manager->canLeadTeam()) {
                return false;
            }
        }

        if ($actorMembership->role === OrganisationRole::Owner) {
            return true;
        }

        if ($actorMembership->role !== OrganisationRole::Manager) {
            return false;
        }

        if ($membership->manager_membership_id !== null && $membership->manager_membership_id !== $actorMembership->id) {
            return false;
        }

        return $manager === null || $manager->id === $actorMembership->id;
    }

    /**
     * Determine whether the user can remove a member from the organisation.
     *
     * Owners may remove anyone except themselves. Managers may remove only
     * employees in their own team.
     */
    public function delete(User $user, OrganisationMembership $membership): bool
    {
        if ($user->getKey() === $membership->user_id) {
            return false;
        }

        $actorMembership = $user->membershipIn($membership->organisation_id);

        if ($actorMembership === null) {
            return false;
        }

        if ($actorMembership->role === OrganisationRole::Owner) {
            return true;
        }

        return $actorMembership->role === OrganisationRole::Manager
            && $membership->role === OrganisationRole::Employee
            && $membership->manager_membership_id === $actorMembership->id;
    }
}
