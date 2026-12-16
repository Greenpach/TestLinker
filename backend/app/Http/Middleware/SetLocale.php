<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Langue des réponses de l'API : en-tête Accept-Language envoyé par la PWA (langue choisie par le membre), sinon français.
 * Les e-mails utilisent la langue enregistrée dans le compte (User::preferredLocale).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales');
        $locale = $request->getPreferredLanguage($supported) ?? config('app.locale');

        if (! in_array($locale, $supported, true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
