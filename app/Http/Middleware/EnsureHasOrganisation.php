<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasOrganisation
{
    /**
     * Redirect authenticated users who do not belong to an organisation to
     * the organisation creation page. Must run after SetCurrentOrganisation.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->currentOrganisation() === null) {
            return redirect()->route('organisations.create');
        }

        return $next($request);
    }
}
