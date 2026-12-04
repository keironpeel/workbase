<?php

namespace App\Models;

use App\Enums\OrganisationRole;
use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name'])]
class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory;

    /**
     * The users that belong to the organisation, with their role on the pivot.
     *
     * @return BelongsToMany<User, $this, Pivot, 'pivot'>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role', 'manager_membership_id')
            ->withTimestamps();
    }

    /**
     * The membership records for this organisation, including role and team lead.
     *
     * @return HasMany<OrganisationMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganisationMembership::class);
    }

    /**
     * The pending and historical invitations for this organisation.
     *
     * @return HasMany<OrganisationInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(OrganisationInvitation::class);
    }

    /**
     * Determine whether the given user is a member of the organisation.
     */
    public function hasMember(User $user): bool
    {
        return $user->membershipIn($this) !== null;
    }

    /**
     * Get the role the given user holds in the organisation, or null when they are not a member.
     */
    public function roleOf(User $user): ?OrganisationRole
    {
        return $user->membershipIn($this)?->role;
    }

    /**
     * Create the organisation and attach the given user as its owner, atomically.
     */
    public static function createWithOwner(string $name, User $owner): self
    {
        return DB::transaction(function () use ($name, $owner) {
            $organisation = new self(['name' => $name]);
            $organisation->slug = self::generateUniqueSlug($name);
            $organisation->save();

            $organisation->users()->attach($owner, [
                'role' => OrganisationRole::Owner->value,
            ]);

            return $organisation;
        });
    }

    /**
     * Generate a slug unique across all organisations from the given name.
     */
    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'organisation';

        $slug = $base;
        $suffix = 2;

        while (self::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
