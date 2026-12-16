<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class RegisterMember
{
    /** @param array{username: string, email: string, password: string, country_code: string, locale?: ?string} $data */
    public function __invoke(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            $now = now();
            $user = User::create([
                'email' => $data['email'],
                'password' => $data['password'],
                'country_code' => $data['country_code'],
                'locale' => $data['locale'] ?? app()->getLocale(),
                'terms_accepted_at' => $now,
                'privacy_accepted_at' => $now,
            ]);
            $user->profile()->create(['username' => $data['username']]);

            return $user;
        });

        event(new Registered($user)); // envoie l'e-mail de vérification

        return $user;
    }
}
