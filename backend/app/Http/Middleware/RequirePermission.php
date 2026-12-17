<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve une route de l'administration (lot 7).
 * Sans paramètre : il suffit d'avoir un rôle d'administration (modérateur ou administrateur).
 * Avec un paramètre : il faut cette permission (l'administrateur les a toutes).
 */
class RequirePermission
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();
        abort_if($user === null, 401);

        $allowed = $permission === null ? $user->isStaff() : $user->hasPermission($permission);
        abort_unless($allowed, 403);

        return $next($request);
    }
}
