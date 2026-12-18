<?php

namespace App\Support\Settings;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Paramètres de la plateforme modifiables depuis l'administration (§4.5).
 * Un paramètre jamais enregistré garde sa valeur par défaut.
 */
class Settings
{
    /** Clé => [type, valeur par défaut]. */
    public const DEFINITIONS = [
        // Fermer temporairement les inscriptions (en cas d'abus, par exemple).
        'registrations_open' => ['bool', true],
        // Adresse affichée sur les pages légales pour exercer ses droits (§17.4).
        'contact_email' => ['string', null],
        // Textes des pages légales ; vides = texte provisoire fourni avec le site.
        'terms_fr' => ['text', null],
        'terms_en' => ['text', null],
        'privacy_fr' => ['text', null],
        'privacy_en' => ['text', null],
    ];

    private const CACHE_KEY = 'platform-settings';

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => DB::table('settings')->pluck('value', 'key')->all());

        $values = [];
        foreach (self::DEFINITIONS as $key => [$type, $default]) {
            $values[$key] = array_key_exists($key, $stored) ? self::cast($type, $stored[$key]) : $default;
        }

        return $values;
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key];
    }

    /** @param array<string, mixed> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFINITIONS)) {
                continue;
            }
            $stored = match (self::DEFINITIONS[$key][0]) {
                'bool' => $value ? '1' : '0',
                default => ($value === null || $value === '') ? null : (string) $value,
            };
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $stored, 'updated_at' => now(), 'created_at' => now()]);
        }
        Cache::forget(self::CACHE_KEY);
    }

    private static function cast(string $type, ?string $value): mixed
    {
        return match ($type) {
            'bool' => $value === '1',
            default => $value,
        };
    }
}
