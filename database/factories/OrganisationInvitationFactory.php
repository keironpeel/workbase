<?php

namespace Database\Factories;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganisationInvitation>
 */
class OrganisationInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organisation_id' => Organisation::factory(),
            'email' => fake()->unique()->safeEmail(),
            'role' => OrganisationRole::Employee,
            'invited_by_user_id' => User::factory(),
            'expires_at' => now()->addDays(OrganisationInvitation::EXPIRY_DAYS),
            'accepted_at' => null,
            'declined_at' => null,
            'revoked_at' => null,
        ];
    }

    /**
     * Indicate that the invitation offers the owner role.
     */
    public function owner(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => OrganisationRole::Owner,
        ]);
    }

    /**
     * Indicate that the invitation offers the manager role.
     */
    public function manager(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => OrganisationRole::Manager,
        ]);
    }

    /**
     * Indicate that the invitation offers the employee role.
     */
    public function employee(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => OrganisationRole::Employee,
        ]);
    }

    /**
     * Indicate that the invitation has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subDay(),
        ]);
    }

    /**
     * Indicate that the invitation has been accepted.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'accepted_at' => now(),
        ]);
    }

    /**
     * Indicate that the invitation has been declined.
     */
    public function declined(): static
    {
        return $this->state(fn (array $attributes): array => [
            'declined_at' => now(),
        ]);
    }

    /**
     * Indicate that the invitation has been revoked.
     */
    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'revoked_at' => now(),
        ]);
    }

    /**
     * Indicate which user sent the invitation.
     */
    public function invitedBy(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'invited_by_user_id' => $user->getKey(),
        ]);
    }
}
