<?php

namespace App\Actions\Organisation;

use App\Models\OrganisationInvitation;
use Illuminate\Support\Facades\DB;

class RevokeOrganisationInvitation
{
    /**
     * Revoke an invitation so its link can no longer be used.
     */
    public function handle(OrganisationInvitation $invitation): void
    {
        DB::transaction(function () use ($invitation): void {
            OrganisationInvitation::query()
                ->whereKey($invitation->getKey())
                ->lockForUpdate()
                ->firstOrFail()
                ->forceFill(['revoked_at' => now()])
                ->save();
        });
    }
}
