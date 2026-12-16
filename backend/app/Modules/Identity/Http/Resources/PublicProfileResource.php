<?php

namespace App\Modules\Identity\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Profil public (§5.2). Ne contient JAMAIS l'adresse e-mail ni aucune donnée privée.
 * Les statistiques seront alimentées par les lots 2 (campagnes) et 4 (participations).
 */
class PublicProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'username' => $this->username,
            'avatar_url' => $this->avatar_path ? Storage::url($this->avatar_path) : null,
            'bio' => $this->bio,
            'country_code' => $this->show_country ? $this->user->country_code : null,
            'member_since' => $this->user->created_at->toIso8601ZuluString(),
            'stats' => [
                'campaigns_published' => 0,
                'tests_completed' => 0,
            ],
        ];
    }
}
