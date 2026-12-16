<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Http\Resources\PublicProfileResource;
use App\Modules\Identity\Models\Profile;

class PublicProfileController extends Controller
{
    public function show(string $username): PublicProfileResource
    {
        $profile = Profile::query()
            ->with('user')
            ->where('username_normalized', Profile::normalize($username))
            ->whereHas('user', fn ($q) => $q->where('status', '!=', User::STATUS_BANNED))
            ->firstOrFail();

        return new PublicProfileResource($profile);
    }
}
