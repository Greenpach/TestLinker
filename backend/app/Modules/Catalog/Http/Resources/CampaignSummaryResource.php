<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Carte d'une campagne dans le catalogue (§6.1).
 * Les indicateurs sont distincts et ne sont jamais fusionnés (§11) ; l'ajout en console et le début de test
 * sont déclaratifs (§11.4) : la PWA l'indique à côté des chiffres.
 */
class CampaignSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $app = $this->application;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'short_description' => $this->short_description,
            'status' => $this->status,
            'accepts_applications' => $this->acceptsApplications(),
            'platforms' => $this->platforms->pluck('platform')->values(),
            'application' => [
                'id' => $app->id,
                'name' => $app->name,
                'icon_url' => ImageStore::url($app->icon_path),
                'category' => new CategoryResource($app->category),
            ],
            'developer' => ['username' => $app->owner->profile->username],
            'capacity' => $this->capacity,
            'stats' => [
                'selected' => $this->selected_count,
                'console_added' => $this->console_added_count,
                'started' => $this->started_count,
            ],
            'reward' => $this->reward_enabled ? [
                'amount' => $this->reward_amount,
                'currency' => $this->reward_currency,
                'per_tester' => true,
            ] : null,
            'target_countries' => $this->countries(),
            'apply_deadline' => $this->apply_deadline?->toDateString(),
            'published_at' => $this->published_at?->toIso8601ZuluString(),
        ];
    }
}
