<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Moderation\Models\AdminLog;
use App\Support\Settings\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Paramètres de la plateforme (permission settings.manage). Chaque changement est journalisé. */
class SettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => Settings::all()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'registrations_open' => ['sometimes', 'boolean'],
            'contact_email' => ['sometimes', 'nullable', 'email:rfc', 'max:254'],
            'terms_fr' => ['sometimes', 'nullable', 'string', 'max:60000'],
            'terms_en' => ['sometimes', 'nullable', 'string', 'max:60000'],
            'privacy_fr' => ['sometimes', 'nullable', 'string', 'max:60000'],
            'privacy_en' => ['sometimes', 'nullable', 'string', 'max:60000'],
        ]);

        $before = Settings::all();
        Settings::put($data);
        $after = Settings::all();

        $changed = array_keys(array_filter($data, fn ($value, $key) => $before[$key] !== $after[$key], ARRAY_FILTER_USE_BOTH));
        if ($changed) {
            // Les textes légaux sont longs : seul le nom des paramètres changés est journalisé.
            AdminLog::record($request->user(), 'settings.updated', null, ['keys' => array_values($changed)]);
        }

        return response()->json(['data' => $after]);
    }
}
