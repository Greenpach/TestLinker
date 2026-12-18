<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Un compte suspendu ou banni est déconnecté immédiatement. Note aussi la dernière activité du membre. */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            abort(403, __('auth.account_'.$user->status));
        }

        // Dernière activité (membres actifs du tableau de bord, §16.1), au plus une écriture par heure.
        $seen = $user?->getRawOriginal('last_seen_at');
        if ($user && ($seen === null || Carbon::parse($seen)->lt(now()->subHour()))) {
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
