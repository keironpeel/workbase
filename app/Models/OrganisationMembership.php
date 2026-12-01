<?php

namespace App\Models;

use App\Enums\OrganisationRole;
use Database\Factories\OrganisationMembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A user's membership of an organisation, including their role and team lead.
 *
 * @property int $id
 * @property int $organisation_id
 * @property int $user_id
 * @property OrganisationRole $role
 * @property int|null $manager_membership_id
 */
#[Fillable(['organisation_id', 'user_id', 'role', 'manager_membership_id'])]
class OrganisationMembership extends Model
{
    /** @use HasFactory<OrganisationMembershipFactory> */
    use HasFactory;

    /**
     * The pivot table backing organisation memberships.
     *
     * @var string
     */
    protected $table = 'organisation_user';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => OrganisationRole::class,
        ];
    }

    /**
     * The organisation this membership belongs to.
     *
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * The user who holds this membership.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The manager or owner who leads this member's team.
     *
     * @return BelongsTo<OrganisationMembership, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_membership_id');
    }

    /**
     * The members whose team this membership leads.
     *
     * @return HasMany<OrganisationMembership, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(self::class, 'manager_membership_id');
    }

    /**
     * Determine whether this membership can lead a team.
     */
    public function canLeadTeam(): bool
    {
        return in_array($this->role, [OrganisationRole::Owner, OrganisationRole::Manager], true);
    }

    /**
     * Determine whether another owner exists in this membership's organisation.
     */
    public function organisationHasAnotherOwner(): bool
    {
        return self::query()
            ->where('organisation_id', $this->organisation_id)
            ->where('role', OrganisationRole::Owner->value)
            ->whereKeyNot($this->getKey())
            ->exists();
    }
}
