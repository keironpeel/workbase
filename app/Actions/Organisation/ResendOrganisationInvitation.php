<?php

namespace App\Actions\Organisation;

use App\Models\OrganisationInvitation;
use App\Models\User;
use App\Notifications\OrganisationInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class ResendOrganisationInvitation
{
    /**
     * Issue a fresh invitation link, extend the expiry, and record who resent it.
     */
    public function handle(OrganisationInvitation $invitation, User $resentBy): OrganisationInvitation
    {
        $invitation = DB::transaction(function () use ($invitation, $resentBy): OrganisationInvitation {
            $locked = OrganisationInvitation::query()
                ->whereKey($invitation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isOpen()) {
                throw ValidationException::withMessages([
                    'invitation' => __('This invitation is no longer open.'),
                ]);
            }

            $locked->forceFill([
                'invited_by_user_id' => $resentBy->getKey(),
                'expires_at' => now()->addDays(OrganisationInvitation::EXPIRY_DAYS),
            ])->save();

            return $locked;
        });

        Notification::route('mail', $invitation->email)
            ->notify((new OrganisationInvitationNotification($invitation))->afterCommit());

        return $invitation;
    }
}
