<?php

namespace App\Http\Controllers;

use App\Enums\OrganisationRole;
use App\Http\Requests\TeamIndexRequest;
use App\Models\Organisation;
use App\Models\OrganisationInvitation;
use App\Models\OrganisationMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    /**
     * Show the organisation's team management page.
     */
    public function index(TeamIndexRequest $request): Response
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 403);

        $organisation = $actor->currentOrganisation();

        abort_if($organisation === null, 404);

        $actorMembership = $actor->membershipIn($organisation);
        $search = trim((string) $request->validated('search'));
        $role = $request->enum('role', OrganisationRole::class);
        $managerFilter = trim((string) $request->validated('manager'));

        $leadMemberships = $organisation->memberships()
            ->whereIn('role', [OrganisationRole::Owner->value, OrganisationRole::Manager->value])
            ->with('user:id,name')
            ->get()
            ->sortBy(fn (OrganisationMembership $membership): string => mb_strtolower($membership->user->name))
            ->values();

        $members = $organisation->memberships()
            ->with(['user:id,name,email', 'manager.user:id,name'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->whereHas('user', function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when($role !== null, fn (Builder $query) => $query->where('role', $role->value))
            ->when($managerFilter === 'me', fn (Builder $query) => $query->where('manager_membership_id', $actorMembership?->id))
            ->when($managerFilter === 'unassigned', fn (Builder $query) => $query
                ->where('role', OrganisationRole::Employee->value)
                ->whereNull('manager_membership_id'))
            ->when(
                $managerFilter !== '' && ! in_array($managerFilter, ['me', 'unassigned'], true),
                function (Builder $query) use ($managerFilter, $organisation): void {
                    $managerMembershipId = $organisation->memberships()
                        ->where('user_id', (int) $managerFilter)
                        ->value('id');

                    $query->where('manager_membership_id', $managerMembershipId);
                },
            )
            ->orderBy('organisation_user.id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (OrganisationMembership $membership): array => $this->memberPayload(
                $membership,
                $actor,
                $leadMemberships,
            ));

        return Inertia::render('team/Index', [
            'members' => $members,
            'invitations' => $this->pendingInvitations($organisation, $actor),
            'invitationExpiryDays' => OrganisationInvitation::EXPIRY_DAYS,
            'filters' => [
                'search' => $search,
                'role' => $role?->value,
                'manager' => $managerFilter,
            ],
            'leadOptions' => $leadMemberships
                ->map(fn (OrganisationMembership $membership): array => [
                    'id' => $membership->user_id,
                    'name' => $membership->user->name,
                ])
                ->all(),
        ]);
    }

    /**
     * List the invitations that have not been accepted or declined.
     *
     * Only owners manage invitations, so other roles receive an empty list.
     *
     * @return array<int, array<string, mixed>>
     */
    private function pendingInvitations(Organisation $organisation, User $actor): array
    {
        if (! Gate::forUser($actor)->allows('manageMembers', $organisation)) {
            return [];
        }

        return $organisation->invitations()
            ->open()
            ->with('invitedBy:id,name')
            ->orderBy('created_at')
            ->limit(100)
            ->get()
            ->map(fn (OrganisationInvitation $invitation): array => [
                'id' => $invitation->getKey(),
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'invited_by' => $invitation->invitedBy?->name,
                'expires_at' => $invitation->expires_at->toFormattedDateString(),
                'is_expired' => $invitation->expires_at->isPast(),
            ])
            ->all();
    }

    /**
     * Build the Inertia payload for a single team member.
     *
     * @param  Collection<int, OrganisationMembership>  $leadMemberships
     * @return array<string, mixed>
     */
    private function memberPayload(
        OrganisationMembership $membership,
        User $actor,
        Collection $leadMemberships,
    ): array {
        $managerOptions = $leadMemberships
            ->filter(fn (OrganisationMembership $lead): bool => Gate::forUser($actor)
                ->allows('updateManager', [$membership, $lead]))
            ->map(fn (OrganisationMembership $lead): array => [
                'id' => $lead->user_id,
                'name' => $lead->user->name,
            ])
            ->values()
            ->all();

        return [
            'id' => $membership->user_id,
            'name' => $membership->user->name,
            'email' => $membership->user->email,
            'role' => $membership->role->value,
            'manager' => $membership->manager === null ? null : [
                'id' => $membership->manager->user_id,
                'name' => $membership->manager->user->name,
            ],
            'manager_options' => $managerOptions,
            'can_unassign_manager' => Gate::forUser($actor)
                ->allows('updateManager', [$membership, null]),
            'is_current_user' => $membership->user_id === $actor->getKey(),
            'joined_at' => $membership->created_at?->toFormattedDateString(),
            'can' => [
                'update_role' => Gate::forUser($actor)->allows('updateRole', $membership),
                'remove' => Gate::forUser($actor)->allows('delete', $membership),
            ],
        ];
    }
}
