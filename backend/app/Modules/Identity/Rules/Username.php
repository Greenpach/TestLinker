<?php

namespace App\Modules\Identity\Rules;

use App\Modules\Identity\Models\Profile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Pseudonyme public : format, mots réservés et unicité insensible à la casse. */
class Username implements ValidationRule
{
    public const PATTERN = '/^[A-Za-z0-9_-]{3,30}$/';

    public const RESERVED = ['admin', 'administrator', 'moderator', 'support', 'help', 'testlinker', 'api', 'root', 'system', 'me', 'null', 'undefined'];

    public function __construct(private readonly ?int $ignoreUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(self::PATTERN, $value)) {
            $fail('validation.username_format')->translate();

            return;
        }

        $normalized = Profile::normalize($value);

        if (in_array($normalized, self::RESERVED, true)) {
            $fail('validation.username_reserved')->translate();

            return;
        }

        $taken = Profile::query()
            ->where('username_normalized', $normalized)
            ->when($this->ignoreUserId, fn ($q) => $q->where('user_id', '!=', $this->ignoreUserId))
            ->exists();

        if ($taken) {
            $fail('validation.username_taken')->translate();
        }
    }
}
