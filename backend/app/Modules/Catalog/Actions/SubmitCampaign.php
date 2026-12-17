<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Envoie un brouillon en modération (la modération préalable est toujours active, décision Q7).
 * Vérifie : e-mail vérifié, règles de conformité acceptées (§17), quota de campagnes actives (Q8).
 */
class SubmitCampaign
{
    public function __construct(private readonly StatusTransitioner $transitioner) {}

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

            $max = $this->maxActiveCampaigns($owner);
            $active = Campaign::query()->active()
                ->whereHas('application', fn ($q) => $q->where('owner_id', $owner->id))
                ->count();

            if ($active >= $max) {
                throw ValidationException::withMessages(['campaign' => __('validation.active_campaigns_limit', ['max' => $max])]);
            }

            $campaign->forceFill([
                'compliance_accepted_at' => now(),
                'submitted_at' => now(),
                'moderation_note' => null,
            ]);

            return $this->transitioner->transition($campaign, CampaignStatus::PendingModeration->value, CampaignStatus::transitions(), $owner);
        });
    }

    /** Offre gratuite : 2 campagnes actives. Les offres Premium arriveront au lot 6. */
    private function maxActiveCampaigns(User $owner): int
    {
        return (int) config('plans.free.max_active_campaigns');
    }
}
