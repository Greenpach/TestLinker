<?php

namespace App\Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** Profil privé : renvoyé uniquement au membre lui-même. */
class MeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->profile;

        return [
            'id' => $this->id,
            'username' => $profile->username,
            'email' => $this->email,
            'email_verified' => $this->hasVerifiedEmail(),
            'country_code' => $this->country_code,
            'locale' => $this->locale,
            'bio' => $profile->bio,
            'avatar_url' => $profile->avatar_path ? Storage::url($profile->avatar_path) : null,
            'show_country' => $profile->show_country,
            'roles' => $this->roles->pluck('name')->values(),
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
