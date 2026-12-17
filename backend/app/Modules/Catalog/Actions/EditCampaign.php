<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Support\RecruitmentLedger;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modifie une campagne (décision produit du 16/12/2026) : un brouillon reste un brouillon ;
 * une campagne publiée (ou complète) repasse en modération et quitte le catalogue pendant la relecture.
 * Les tests déjà lancés continuent. La capacité ne descend jamais sous le nombre de sélectionnés actifs.
 */
class EditCampaign
{
    public function __construct(
        private readonly SaveCampaign $save,
        private readonly RecruitmentLedger $ledger,
        private readonly StatusTransitioner $transitioner,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{platform: string, options?: array|null, demo_credentials?: string|null}>  $platforms
     * @param  list<string>|null  $countries
     */
    public function __invoke(Campaign $campaign, User $actor, array $data, array $platforms, ?array $countries): Campaign
    {
        return DB::transaction(function () use ($campaign, $actor, $data, $platforms, $countries) {
            // Même verrou que le recrutement : aucune sélection ne peut arriver pendant la modification.
            $campaign = $this->ledger->lockCampaign($campaign->id);
            $status = $campaign->statusEnum();
            if (! $status->isEditable()) {
                throw ValidationException::withMessages(['campaign' => __('validation.campaign_not_editable')]);
            }

            $active = $this->ledger->activeCount($campaign);
            if (isset($data['capacity']) && (int) $data['capacity'] < $active) {
                throw ValidationException::withMessages(['capacity' => __('validation.capacity_below_selected', ['count' => $active])]);
            }

            $campaign = ($this->save)($campaign->application, $campaign, $data, $platforms, $countries);

            if ($status->requiresRemoderation()) {
                $campaign->forceFill(['submitted_at' => now(), 'moderation_note' => null]);
                $this->transitioner->transition($campaign, CampaignStatus::PendingModeration->value, CampaignStatus::transitions(), $actor, 'edited');
            }

            return $campaign;
        });
    }
}
