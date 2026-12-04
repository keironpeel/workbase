<?php

namespace App\Actions\Organisation;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\User;
use App\Notifications\OrganisationInvitationNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteOrganisationMember
{
    /**
     * Invite an email address to join the organisation.
     *
     * A single invitation row exists per organisation and email address. If a
     * previous invitation expired, was declined, or was accepted by a member
     * who has since been removed, the same row is reused so the unique index
     * continues to describe the current invitation.
     */
    public function handle(
        Organisation $organisation,
        string $email,
        OrganisationRole $role,
        User $invitedBy,
    ): OrganisationInvitation {
        $email = Str::lower(trim($email));

        $invitation = DB::transaction(function () use ($organisation, $email, $role, $invitedBy): OrganisationInvitation {
            Organisation::query()->whereKey($organisation->getKey())->lockForUpdate()->firstOrFail();

            if ($this->isMember($organisation, $email)) {
                throw ValidationException::withMessages([
                    'email' => __('That person is already a member of this organisation.'),
                ]);
            }

            $existing = $organisation->invitations()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($existing?->isPending()) {
                throw ValidationException::withMessages([
                    'email' => __('That person already has a pending invitation.'),
                ]);
            }

            $attributes = [
                'email' => $email,
                'role' => $role,
                'invited_by_user_id' => $invitedBy->getKey(),
                'expires_at' => now()->addDays(OrganisationInvitation::EXPIRY_DAYS),
                'accepted_at' => null,
                'declined_at' => null,
                'revoked_at' => null,
            ];

            if ($existing === null) {
                return $organisation->invitations()->create($attributes);
            }

            $existing->update($attributes);

            return $existing;
        });

        $this->notify($invitation);

        return $invitation;
    }

    /**
     * Determine whether the email address already belongs to a member.
     */
    private function isMember(Organisation $organisation, string $email): bool
    {
        return $organisation->memberships()
            ->whereHas('user', fn (Builder $query): Builder => $query->where('email', $email))
            ->exists();
    }

    /**
     * Send the invitation email after the invitation is committed.
     */
    private function notify(OrganisationInvitation $invitation): void
    {
        Notification::route('mail', $invitation->email)
            ->notify((new OrganisationInvitationNotification($invitation))->afterCommit());
    }
}
