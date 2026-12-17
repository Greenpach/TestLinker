<?php

namespace App\Support\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Lien de test (§6.4, §7) : https uniquement, avec un nom d'hôte, sans identifiants ni espaces,
 * 2048 caractères au plus. Exclut donc javascript:, data:, http: et les adresses relatives.
 * Le message d'erreur ne reprend jamais la valeur saisie.
 */
class SafeTestUrl implements ValidationRule
{
    public const MAX = 2048;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::passes($value)) {
            $fail('validation.test_url')->translate();
        }
    }

    public static function passes(string $value): bool
    {
        if ($value === '' || strlen($value) > self::MAX || preg_match('/[\s\x00-\x1F\x7F]/', $value)) {
            return false;
        }
        $parts = parse_url($value);
        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https' || ! str_starts_with(strtolower($value), 'https://')) {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $host = $parts['host'] ?? '';

        return $host !== '' && (bool) preg_match('/^[a-z0-9.-]+$/i', $host) && str_contains($host, '.');
    }
}
