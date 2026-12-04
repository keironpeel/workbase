<?php

namespace App\Notifications;

use App\Models\OrganisationInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class OrganisationInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create the invitation notification for an email address without an account.
     */
    public function __construct(public OrganisationInvitation $invitation) {}

    /**
     * Get the notification channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Skip the email when the invitation has been revoked or answered before
     * the queued job runs.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return OrganisationInvitation::query()
            ->whereKey($this->invitation->getKey())
            ->whereNull('accepted_at')
            ->whereNull('declined_at')
            ->whereNull('revoked_at')
            ->exists();
    }

    /**
     * Build the invitation email.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $organisation = $this->invitation->organisation;
        $inviter = $this->invitation->invitedBy;

        $message = (new MailMessage)
            ->subject(__('You have been invited to join :organisation', [
                'organisation' => $organisation->name,
            ]))
            ->greeting(__('Hello!'));

        $message->line($inviter === null
            ? __('You have been invited to join :organisation.', ['organisation' => $organisation->name])
            : __(':inviter has invited you to join :organisation.', [
                'inviter' => $inviter->name,
                'organisation' => $organisation->name,
            ]));

        return $message
            ->line(__('You have been invited as :role.', [
                'role' => Str::headline($this->invitation->role->value),
            ]))
            ->action(__('Accept invitation'), $this->acceptUrl())
            ->line(__('This invitation expires on :date.', [
                'date' => $this->invitation->expires_at->toFormattedDateString(),
            ]))
            ->salutation(__('Regards, :name', ['name' => config('app.name')]));
    }

    /**
     * Build a signed link that expires with the invitation.
     */
    private function acceptUrl(): string
    {
        return URL::temporarySignedRoute(
            'invitations.show',
            $this->invitation->expires_at,
            ['invitation' => $this->invitation->getKey()],
        );
    }
}
