<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public const PASSWORD = 'password-de-test';

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make(self::PASSWORD),
            'country_code' => 'CI',
            'locale' => 'fr',
            'status' => User::STATUS_ACTIVE,
            'terms_accepted_at' => now(),
            'privacy_accepted_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /** Chaque membre a un profil. */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if (! $user->profile()->exists()) {
                $user->profile()->create(['username' => 'user_'.Str::lower(Str::random(8))]);
            }
        });
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => User::STATUS_SUSPENDED]);
    }

    public function banned(): static
    {
        return $this->state(fn () => ['status' => User::STATUS_BANNED]);
    }
}
