<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Identity\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Profile> */
class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'username' => 'user_'.Str::lower(Str::random(8)),
            'bio' => null,
            'show_country' => true,
        ];
    }
}
