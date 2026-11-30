<?php

namespace App\Http\Middleware;

use App\Models\Organisation;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentOrganisation
{
    /**
     * Resolve which organisation the authenticated user is acting within and
     * validate it against their actual memberships on every request.
     *
     * The session value is only ever a hint: if it is missing, stale, or points
     * at an organisation the user no longer belongs to, it is replaced with the
     * user's first membership (or cleared when they have none).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $user->setCurrentOrganisation($this->resolve($user, $request));
        }

        return $next($request);
    }

    /**
     * Resolve the current organisation for the given user.
     */
    private function resolve(User $user, Request $request): ?Organisation
    {
        $sessionId = $request->session()->get('current_organisation_id');

        $organisation = $sessionId
            ? $user->organisations()->whereKey($sessionId)->first()
            : null;

        if ($organisation === null) {
            $organisation = $user->organisations()->orderBy('organisations.id')->first();
        }

        if ($organisation === null) {
            $request->session()->forget('current_organisation_id');
        } else {
            $request->session()->put('current_organisation_id', $organisation->getKey());
        }

        return $organisation;
    }
}
