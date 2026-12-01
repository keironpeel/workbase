<?php

namespace App\Models;

use App\Enums\OrganisationRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The organisation the user is currently acting within, resolved per request.
     */
    protected ?Organisation $currentOrganisation = null;

    /**
     * Membership records resolved during this request, keyed by organisation id.
     *
     * @var array<int, OrganisationMembership|null>
     */
    protected array $membershipsByOrganisation = [];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * The organisations the user belongs to, with their role on the pivot.
     *
     * @return BelongsToMany<Organisation, $this, Pivot, 'pivot'>
     */
    public function organisations(): BelongsToMany
    {
        return $this->belongsToMany(Organisation::class)
            ->withPivot('role', 'manager_membership_id')
            ->withTimestamps();
    }

    /**
     * The user's organisation membership records.
     *
     * @return HasMany<OrganisationMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganisationMembership::class);
    }

    /**
     * Get the user's membership of the given organisation, cached for this request.
     */
    public function membershipIn(Organisation|int $organisation): ?OrganisationMembership
    {
        $organisationId = $organisation instanceof Organisation
            ? (int) $organisation->getKey()
            : $organisation;

        if (! array_key_exists($organisationId, $this->membershipsByOrganisation)) {
            $this->membershipsByOrganisation[$organisationId] = OrganisationMembership::query()
                ->where('organisation_id', $organisationId)
                ->where('user_id', $this->getKey())
                ->first();
        }

        return $this->membershipsByOrganisation[$organisationId];
    }

    /**
     * Set the organisation resolved for the current request.
     */
    public function setCurrentOrganisation(?Organisation $organisation): void
    {
        $this->currentOrganisation = $organisation;
    }

    /**
     * Get the organisation resolved for the current request, if any.
     */
    public function currentOrganisation(): ?Organisation
    {
        return $this->currentOrganisation;
    }

    /**
     * Get the role the user holds in their current organisation, if any.
     */
    public function currentOrganisationRole(): ?OrganisationRole
    {
        return $this->currentOrganisationMembership()?->role;
    }

    /**
     * Get the user's membership of their current organisation, if any.
     */
    public function currentOrganisationMembership(): ?OrganisationMembership
    {
        return $this->currentOrganisation === null
            ? null
            : $this->membershipIn($this->currentOrganisation);
    }
}
