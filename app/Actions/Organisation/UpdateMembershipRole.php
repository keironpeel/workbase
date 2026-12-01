<?php

namespace App\Actions\Organisation;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateMembershipRole
{
    /**
     * Change a member's role, keeping team assignments consistent.
     *
     * The organisation row is locked first so concurrent role changes within
     * one organisation run one at a time, and the last-owner invariant cannot
     * be defeated by two requests demoting different owners at once.
     */
    public function handle(OrganisationMembership $membership, OrganisationRole $role): void
    {
        $organisationId = (int) $membership->organisation_id;

        DB::transaction(function () use ($membership, $role, $organisationId): void {
            Organisation::query()->whereKey($organisationId)->lockForUpdate()->firstOrFail();

            $locked = OrganisationMembership::query()
                ->whereKey($membership->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $locked->role === OrganisationRole::Owner
                && $role !== OrganisationRole::Owner
                && ! $locked->organisationHasAnotherOwner()
            ) {
                throw ValidationException::withMessages([
                    'role' => __('An organisation must keep at least one owner.'),
                ]);
            }

            if ($role !== OrganisationRole::Employee) {
                $locked->manager_membership_id = null;
            }

            if ($role === OrganisationRole::Employee && $locked->role !== OrganisationRole::Employee) {
                $locked->reports()->update(['manager_membership_id' => null]);
            }

            $locked->role = $role;
            $locked->save();
        });
    }
}
