<?php

namespace App\Policies;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\User;

class OrganisationPolicy
{
    /**
     * Determine whether the user can view the organisation (i.e. is a member).
     */
    public function view(User $user, Organisation $organisation): bool
    {
        return $organisation->hasMember($user);
    }

    /**
     * Determine whether the user can update organisation settings.
     * Settings changes are restricted to owners.
     */
    public function update(User $user, Organisation $organisation): bool
    {
        return $organisation->roleOf($user) === OrganisationRole::Owner;
    }

    /**
     * Determine whether the user can view the organisation's team management page.
     * Team management is available to owners and managers.
     */
    public function viewTeam(User $user, Organisation $organisation): bool
    {
        return in_array(
            $organisation->roleOf($user),
            [OrganisationRole::Owner, OrganisationRole::Manager],
            true,
        );
    }

    /**
     * Determine whether the user can manage member roles.
     * Member management is restricted to owners.
     */
    public function manageMembers(User $user, Organisation $organisation): bool
    {
        return $organisation->roleOf($user) === OrganisationRole::Owner;
    }
}
