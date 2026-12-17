<?php

namespace App\Modules\Identity\Http\Resources;

use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'avatar_url' => ImageStore::url($profile->avatar_path),
            'show_country' => $profile->show_country,
            'roles' => $this->roles->pluck('name')->values(),
            'can_moderate' => $this->hasPermission('campaigns.moderate'),
            // Espace d'administration (lot 7) : la PWA masque les écrans, le serveur vérifie chaque route.
            'is_staff' => $this->isStaff(),
            'permissions' => $this->isStaff() ? $this->permissionNames() : [],
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
