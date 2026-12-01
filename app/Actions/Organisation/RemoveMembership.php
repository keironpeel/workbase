<?php

namespace App\Actions\Organisation;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemoveMembership
{
    /**
     * Remove a member from their organisation without deleting their account.
     *
     * The organisation row is locked first so concurrent role changes and
     * removals within one organisation run one at a time.
     */
    public function handle(OrganisationMembership $membership): void
    {
        $organisationId = (int) $membership->organisation_id;

        DB::transaction(function () use ($membership, $organisationId): void {
            Organisation::query()->whereKey($organisationId)->lockForUpdate()->firstOrFail();

            $locked = OrganisationMembership::query()
                ->whereKey($membership->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->role === OrganisationRole::Owner && ! $locked->organisationHasAnotherOwner()) {
                throw ValidationException::withMessages([
                    'member' => __('An organisation must keep at least one owner.'),
                ]);
            }

            $locked->reports()->update(['manager_membership_id' => null]);

            $locked->delete();
        });
    }
}
