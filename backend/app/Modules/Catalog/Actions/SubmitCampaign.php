<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Billing\Support\Plans;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Envoie un brouillon en modération (la modération préalable est toujours active, décision Q7).
 * Vérifie : e-mail vérifié, règles de conformité acceptées (§17), quota de campagnes actives de l'offre (Q8, lot 6).
 */
class SubmitCampaign
{
    public function __construct(
        private readonly StatusTransitioner $transitioner,
        private readonly Plans $plans,
    ) {}

    public function __invoke(Campaign $campaign, User $owner, bool $complianceAccepted): Campaign
    {
        if (! $owner->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['campaign' => __('validation.email_not_verified')]);
        }
        if (! $complianceAccepted) {
            throw ValidationException::withMessages(['compliance_accepted' => __('validation.compliance_required')]);
        }

        return DB::transaction(function () use ($campaign, $owner) {
            // Verrou sur le membre : deux soumissions simultanées ne peuvent pas dépasser le quota.
            User::query()->whereKey($owner->id)->lockForUpdate()->first();

            // Quota de l'offre en vigueur : 2 en gratuit, davantage en Premium (lot 6).
            $max = $this->plans->maxActiveCampaigns($owner);
            if ($this->plans->activeCampaigns($owner) >= $max) {
                $key = Plans::billingEnabled() ? 'validation.active_campaigns_limit' : 'validation.active_campaigns_limit_all';
                throw ValidationException::withMessages(['campaign' => __($key, ['max' => $max])]);
            }

            $campaign->forceFill([
                'compliance_accepted_at' => now(),
                'submitted_at' => now(),
                'moderation_note' => null,
            ]);

            return $this->transitioner->transition($campaign, CampaignStatus::PendingModeration->value, CampaignStatus::transitions(), $owner);
        });
    }
}
