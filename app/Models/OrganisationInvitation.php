<?php

namespace App\Models;

use App\Enums\OrganisationRole;
use Database\Factories\OrganisationInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An invitation for an email address to join an organisation.
 *
 * A single row exists per organisation and email address. Inviting the same
 * address again reuses the row, so the role and expiry always describe the
 * most recent invitation.
 *
 * @property int $id
 * @property int $organisation_id
 * @property string $email
 * @property OrganisationRole $role
 * @property int|null $invited_by_user_id
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $declined_at
 * @property Carbon|null $revoked_at
 */
#[Fillable(['organisation_id', 'email', 'role', 'invited_by_user_id', 'expires_at', 'accepted_at', 'declined_at', 'revoked_at'])]
class OrganisationInvitation extends Model
{
    /** @use HasFactory<OrganisationInvitationFactory> */
    use HasFactory;

    /**
     * The number of days an invitation remains valid after it is sent.
     */
    public const int EXPIRY_DAYS = 7;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => OrganisationRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'declined_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * Always store the invited email address in lowercase.
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::lower(trim($value)),
        );
    }

    /**
     * The organisation the invited user may join.
     *
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * The user who sent the most recent invitation.
     *
     * @return BelongsTo<User, $this>
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    /**
     * Determine whether the invitation was sent to the given user's email.
     */
    public function isFor(User $user): bool
    {
        return Str::lower($user->email) === $this->email;
    }

    /**
     * Determine whether the invitation can still be accepted.
     */
    public function isPending(): bool
    {
        return $this->isOpen() && $this->expires_at->isFuture();
    }

    /**
     * Determine whether the invitation is awaiting a response or has expired.
     */
    public function isOpen(): bool
    {
        return $this->accepted_at === null
            && $this->declined_at === null
            && $this->revoked_at === null;
    }

    /**
     * Limit the query to invitations that have not been accepted or declined.
     *
     * @param  Builder<OrganisationInvitation>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('accepted_at')
            ->whereNull('declined_at')
            ->whereNull('revoked_at');
    }
}
