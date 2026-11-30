# ADR 0001: Organisation membership and data scoping

- Status: Accepted
- Date: 2026-11-30

## Context

Workbase is a multi-tenant operations platform (see `PROJECT_BRIEF.md` §3.1 and
§5.1). Every user belongs to exactly one organisation for now, and no user may
ever read or write another organisation's data. The brief also hints at future
multi-organisation membership, and invitations are explicitly deferred to a later
task.

This ADR records how organisations, membership, roles, and org-scoped access are
modelled, so later features (invitations, multi-org switching, more granular
permissions) extend the same design instead of fighting it.

## Decision

1. **Membership lives in a `organisation_user` pivot table** with a `role`
   column — not as an `organisation_id` foreign key on `users`. Roles are
   properties of a membership, and the pivot makes a future second organisation
   a data change, not a schema change.
2. **Roles are a PHP enum** (`App\Enums\OrganisationRole`: `owner`, `manager`,
   `employee`) stored as a string column. Authorisation uses an
   `OrganisationPolicy` (`view`, `update`, `manageMembers`), not a roles table
   or a permission package.
3. **The current organisation is held in the session**
   (`current_organisation_id`) and re-validated against real memberships on every
   request by `SetCurrentOrganisation`, which then caches the resolved
   organisation on the `User` instance and shares it to Inertia as
   `organisation.current` / `organisation.role`.
4. **Org scoping is explicit, not a global scope.** Controllers and models query
   through the current organisation (`$org->users()->…`, `whereKey` +
   `firstOrFail`), with the policy as a second layer. There is no hidden global
   `GlobalScope`; a manipulated identifier must produce a 404, which explicit
   scoping gives naturally.
5. **Owner is derived from the pivot** (`role = 'owner'`). The `organisations`
   table has no `owner_id` column.
6. **The URL slug is derived from the name** (`Str::slug`, suffixed `-2`,
   `-3`… on collision) and is not user-editable. Organisation creation happens
   in a transaction via `Organisation::createWithOwner()` so a name change can
   never desynchronise the slug or leave an organisation without an owner.
7. **Users with no organisation are redirected** by `EnsureHasOrganisation` to
   `organisations.create`; only those users may create one
   (`StoreOrganisationRequest::authorize()`).

## Options considered

### Membership: pivot vs `organisation_id` on `users`

- `organisation_id` on `users` is one fewer table, but ties the role to the
  user rather than the membership, and makes multi-org a breaking migration
  later.
- **Chosen: pivot**, because the brief already hints at multi-org and the
  `role` column naturally belongs to the membership record. Invitations (a
  later task) attach a pivot row on acceptance — no schema change needed.

### Roles: enum + policy vs roles table / package

- A roles table or a package (Spatie permissions) buys dynamic role editing but
  adds tables, seeders and cache invalidation for three fixed roles.
- **Chosen: PHP enum + `OrganisationPolicy`**, because the current role set is
  fixed and small. Adding a role is an enum case plus a policy branch; the
  string column means no migration for new values.

### Scoping: global scope vs explicit queries

- A global scope silently filters every query — convenient, but it hides
  behaviour, breaks unrelated queries (counts, jobs, notifications), and makes a
  404-vs-403 outcome hard to reason about.
- **Chosen: explicit scoping + policies**, because isolation must be auditable.
  Every org-scoped query names its organisation, and `firstOrFail` on a
  constrained query returns 404 without confirming that another tenant's record
  exists.

### Current org: session vs URL segment vs column

- A URL prefix (`/org/{org}/…`) is shareable and stateless but a large routing
  change this early; a `current_organisation_id` column on `users` writes to
  the user's row on every switch and races with concurrent requests.
- **Chosen: session**, validated against memberships on each request. A stale
  or forged session value is ignored (falls back to the first membership), so
  the session is a hint, never a trust boundary.

## Consequences

- **Positive:** hard isolation is enforced in two places (query scoping and the
  policy); invitations and multi-org land as additive changes; there are no
  global-scope surprises in jobs or reports.
- **Negative / accepted trade-offs:** every org-scoped controller must
  remember to query through the organisation (the cross-tenant test guards
  this); role changes are a deploy, not an admin screen; the slug is immutable,
  so a rename keeps the old URL.
- **Risks:** a future feature that queries `Organisation::…`-free tables could
  leak data. Mitigation: the cross-tenant feature tests must grow with each new
  org-scoped resource.

## Learning notes

- `SetCurrentOrganisation` must run **before** `HandleInertiaRequests` in the
  web group: Inertia resolves shared props before `$next($request)`, so a
  later-running middleware would be invisible to `share()` on that request.
- Factories run under `Model::unguarded()`, so the factory may set the
  non-fillable `slug` even though `#[Fillable]` only lists `name`.
- `BelongsToMany` generics need the declaring model as `$this` in PHPDoc
  (`BelongsToMany<User, $this, Pivot, 'pivot'>`) to satisfy PHPStan level 7.
- Wayfinder must be regenerated with `--with-form` (the Vite plugin passes
  `formVariants: true`) or `.form()` is missing from generated routes.
