<?php

namespace App\Actions\Organisation;

use App\Models\OrganisationInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeclineOrganisationInvitation
{
    /**
     * Decline the invitation without creating a membership.
     */
    public function handle(OrganisationInvitation $invitation): void
    {
        DB::transaction(function () use ($invitation): void {
            $locked = OrganisationInvitation::query()
                ->whereKey($invitation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPending()) {
                throw ValidationException::withMessages([
                    'invitation' => __('This invitation is no longer valid.'),
                ]);
            }

            $locked->forceFill(['declined_at' => now()])->save();
        });
    }
}
