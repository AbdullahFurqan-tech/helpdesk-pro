<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Abort unless the signed-in user holds at least one of the permissions.
     *
     * Usage: ->middleware('permission:users.manage')
     *        ->middleware('permission:tickets.view-all,tickets.view-assigned')
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_if($user === null, 401);

        abort_unless($user->hasAnyPermission($permissions), 403);

        return $next($request);
    }
}
