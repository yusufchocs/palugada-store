<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Used as "role:OWNER" or "role:CASHIER,OWNER", after the "auth" middleware.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && $user->hasRole(...array_map(UserRole::from(...), $roles)),
            403,
        );

        return $next($request);
    }
}
