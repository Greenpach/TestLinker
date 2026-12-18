<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Settings\Settings;
use Illuminate\Http\JsonResponse;

/**
 * Pages légales (§17.4) : conditions d'utilisation et politique de confidentialité.
 * Tant que l'administration n'a pas saisi le texte définitif, un texte provisoire est servi.
 */
class LegalController extends Controller
{
    public function show(string $page): JsonResponse
    {
        $locale = app()->getLocale() === 'en' ? 'en' : 'fr';
        $text = Settings::get("{$page}_{$locale}");

        return response()->json(['data' => [
            'page' => $page,
            'provisional' => $text === null,
            'text' => $text ?? __("legal.$page"),
            'contact_email' => Settings::get('contact_email'),
        ]]);
    }
}
