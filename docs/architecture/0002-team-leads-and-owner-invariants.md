# ADR 0002: Team leads, role changes and owner invariants

- Status: Accepted
- Date: 2026-12-01

## Context

ADR 0001 modelled roles as properties of a membership and left invitations and
team structure for later. The team-management task adds the first real
member-management screen, which raises questions ADR 0001 did not answer:

- Who may see the team page, and who may change which member?
- How is a "team" represented when there are only three roles?
- What stops an organisation being left without an owner, including when an
  owner deletes their account?
- How do concurrent requests interact when two owners act at the same time?

This ADR records the resulting rules so later features (invitations, projects,
task assignment) reuse them rather than inventing a parallel model.

## Decision

1. **A team is a lead plus their reports, stored as a self-reference.** An
   employee's `manager_membership_id` on `organisation_user` points at another
   membership row in the same organisation. Owners and managers may lead a
   team (`canLeadTeam()`); employees may not. A member has at most one lead:
   the column holds a single value, so "one employee, one team lead" is a
   schema guarantee rather than an application check.

2. **The HTTP payload addresses the lead by user id, the column stores the
   membership id.** `manager_user_id` is what the client sends and what the
   policy receives; the database column is `manager_membership_id` because the
   membership row is the durable record (a user could leave and rejoin). The
   controller resolves the user id to a membership inside the current
   organisation and returns 404 otherwise, so another tenant's member is never
   addressable.

3. **Assignment rules are split by actor.** Owners may assign any employee to
   any lead (or leave them unassigned). Managers may only claim unassigned
   employees for themselves, keep their existing reports, and release those
   reports back to unassigned. An employee cannot manage teams at all. These
   rules live in `OrganisationMembershipPolicy::updateManager()`, and
   `AssignMembershipManager` re-checks the invariants that must hold regardless
   of caller (employee target, same organisation, lead role).

4. **Role changes are owner-only, and nobody may change their own role.**
   Self-service role changes would let an owner demote themselves and then hit
   a forbidden team page on the redirect. Self-removal is blocked for the same
   family of reasons: it would either strand the organisation or produce a
   confusing 403.

5. **Demoting or removing a lead unassigns their reports** rather than leaving
   dangling links. `UpdateMembershipRole` clears `manager_membership_id` when a
   member stops being an employee, and `RemoveMembership` clears it for the
   removed member's reports.

6. **Every organisation keeps at least one owner, enforced under a lock.** The
   last-owner check lives in `OrganisationMembership::organisationHasAnotherOwner()`
   and is used by `UpdateMembershipRole`, `RemoveMembership`, and
   `ProfileController::destroy()`. Each path runs in a transaction that locks
   the **organisation row first**, then the membership row. Locking in one
   agreed order means two owners demoting each other, or both deleting their
   accounts, serialise instead of both passing the check.

7. **Visibility is a shared server-provided capability, not a client role
   check.** `HandleInertiaRequests` shares `organisation.can.update` and
   `organisation.can.view_team`, evaluated with the same policies that guard
   the routes. The sidebar and settings page read those flags instead of
   comparing `role` strings in JavaScript, so UI visibility and backend
   authorisation cannot drift apart.

## Options considered

### Model a team as its own table

- A `teams` table (id, organisation, lead) with a `team_id` on memberships is
  the obvious shape once there are named teams or several leads per employee.
- **Chosen: self-referencing membership**, because the brief only needs
  "assigned team members" and "manager", and one lead per employee is the
  current rule. A `teams` table now would add a join and an
  owner/membership-consistency problem with no feature to justify it.

### Enforce the last-owner rule in the policy alone

- A policy check reads well and covers every controller that calls it.
- **Chosen: policy plus an action-level guard under a lock.** Policies run
  before the write and see stale data; two concurrent demotions can both pass.
  The guard runs inside the transaction with `lockForUpdate()`, which is what
  actually protects the invariant. The policy still answers "may this actor
  attempt this?" for a fast 403.

### Check the last owner by counting rows without a lock

- Simpler, and correct under sequential traffic.
- **Chosen: lock the organisation row**, because a count is only a snapshot.
  Locking one row per organisation (rather than every membership) keeps the
  lock short and gives a single, stable ordering key for all membership
  writes.

### Let owners change their own role

- Saves a support request when an owner wants to step down.
- **Chosen: forbid it.** The redirect after a successful PATCH re-renders the
  team page, which a demoted owner can no longer open, producing a 403 that
  looks like an error. Transferring ownership is a deliberate action that
  should be modelled explicitly (another owner promotes someone, then they
  step down), not a side effect of a dropdown.

## Consequences

- **Positive:** the last-owner invariant is enforced at the only place writes
  happen, one lock ordering covers role changes, removals, and account
  deletion, and the UI cannot show a Team link the backend would reject.
- **Negative / accepted trade-offs:** "team" is implicit (lead + reports), so
  named teams or a lead with multiple teams will need a follow-up ADR and a
  migration; transfers of ownership require a second owner to act first;
  locking the organisation row serialises all membership writes per
  organisation, which is negligible at small-business scale.
- **Risks:** a future writer that touches memberships outside these actions
  could bypass the last-owner guard. Mitigation: route membership writes
  through the `App\Actions\Organisation` classes and extend the tests when a
  new writer appears.

## Learning notes

- Lock ordering matters more than the lock itself: taking the membership row
  before the organisation row in one code path and the reverse in another is
  enough to deadlock under concurrent traffic.
- `Auth::logout()` must run **before** `$user->delete()`. The session guard
  cycles the remember token on logout, and saving that token on a deleted
  model re-inserts the row, so the account silently survives its own deletion.
- A policy that inspects `$membership->organisation` triggers a query per row
  when a page evaluates it in a loop. Using the foreign key
  (`organisation_id`) plus `User::membershipIn()`'s per-request cache keeps the
  team page at one membership query regardless of page size.
