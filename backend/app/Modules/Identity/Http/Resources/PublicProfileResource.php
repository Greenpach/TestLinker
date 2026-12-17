<?php

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Support\Reputation;
use App\Modules\Rewards\Enums\RewardStatus;
use App\Modules\Rewards\Models\RewardRecord;
use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Profil public (§5.2). Ne contient JAMAIS l'adresse e-mail ni aucune donnée privée.
 * La réputation est calculée par une formule publique (Q16, voir Reputation) ; son détail est renvoyé pour être affiché.
 */
class PublicProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->user;
        $reputation = Reputation::for($user);

        return [
            'username' => $this->username,
            'avatar_url' => ImageStore::url($this->avatar_path),
            'bio' => $this->bio,
            'country_code' => $this->show_country ? $this->user->country_code : null,
            'member_since' => $this->user->created_at->toIso8601ZuluString(),
            'stats' => [
                'campaigns_published' => Campaign::query()->whereNotNull('published_at')
                    ->whereHas('application', fn ($q) => $q->where('owner_id', $user->id))->count(),
                'tests_completed' => $reputation['counts']['tests_validated'],
                // Récompenses dont le testeur a confirmé la réception (côté développeur).
                'rewards_confirmed' => RewardRecord::query()->where('status', RewardStatus::Received->value)
                    ->whereHas('participation.candidate.campaign.application', fn ($q) => $q->where('owner_id', $user->id))->count(),
            ],
            'reputation' => $reputation,
        ];
    }
}
