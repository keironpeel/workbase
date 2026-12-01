<?php

namespace Database\Factories;

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganisationMembership>
 */
class OrganisationMembershipFactory extends Factory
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
            'user_id' => User::factory(),
            'role' => OrganisationRole::Employee,
            'manager_membership_id' => null,
        ];
    }

    /**
     * Indicate that the membership belongs to an owner.
     */
    public function owner(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => OrganisationRole::Owner,
        ]);
    }

    /**
     * Indicate that the membership belongs to a manager.
     */
    public function manager(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => OrganisationRole::Manager,
        ]);
    }

    /**
     * Indicate that the membership belongs to an employee.
     */
    public function employee(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => OrganisationRole::Employee,
        ]);
    }

    /**
     * Indicate that the member reports to the given team lead.
     */
    public function reportsTo(OrganisationMembership $manager): static
    {
        return $this->state(fn (array $attributes): array => [
            'manager_membership_id' => $manager->getKey(),
        ]);
    }
}
