<?php

use App\Enums\OrganisationRole;
use App\Models\Organisation;
use App\Models\OrganisationMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Create an organisation owned by the given user, or a new one.
 *
 * @return array{0: Organisation, 1: User, 2: OrganisationMembership}
 */
function organisationWithOwner(?User $owner = null): array
{
    $owner ??= User::factory()->create();

    $organisation = Organisation::createWithOwner('Acme Inc.', $owner);

    $membership = $organisation->memberships()
        ->where('user_id', $owner->getKey())
        ->firstOrFail();

    return [$organisation, $owner, $membership];
}

/**
 * Add a member with the given role to an organisation.
 */
function addOrganisationMember(
    Organisation $organisation,
    OrganisationRole $role,
    ?OrganisationMembership $manager = null,
    ?User $user = null,
): OrganisationMembership {
    return OrganisationMembership::factory()
        ->for($organisation)
        ->for($user ?? User::factory()->create(), 'user')
        ->state([
            'role' => $role,
            'manager_membership_id' => $manager?->getKey(),
        ])
        ->create();
}

/**
 * Get the founding owner's membership for an organisation.
 */
function organisationOwnerMembership(Organisation $organisation): OrganisationMembership
{
    return $organisation->memberships()
        ->where('role', OrganisationRole::Owner->value)
        ->firstOrFail();
}
