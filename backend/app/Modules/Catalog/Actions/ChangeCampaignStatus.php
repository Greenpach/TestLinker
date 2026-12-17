<?php

namespace App\Modules\Catalog\Actions;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Catalog\Notifications\CampaignModerated;
use App\Support\StatusHistory\StatusTransitioner;
use Illuminate\Support\Facades\DB;

/** Changements de statut du propriétaire et de la modération, tous historisés. */
class ChangeCampaignStatus
{
    public function __construct(private readonly StatusTransitioner $transitioner) {}

    public function __invoke(Campaign $campaign, CampaignStatus $to, User $actor, ?string $reason = null, bool $notifyOwner = false): Campaign
    {
        $from = $campaign->status;

        $campaign = DB::transaction(function () use ($campaign, $to, $actor, $reason) {
            match ($to) {
                CampaignStatus::Published => $campaign->published_at ??= now(),
                CampaignStatus::InProgress => $campaign->closed_at = now(),
                CampaignStatus::Completed => $campaign->completed_at = now(),
                default => null,
            };
            if ($reason !== null) {
                $campaign->moderation_note = $reason;
            }

            return $this->transitioner->transition($campaign, $to->value, CampaignStatus::transitions(), $actor, $reason);
        });

        if ($notifyOwner) {
            $campaign->owner()?->notify(new CampaignModerated($campaign, $from, $to->value, $reason));
        }

        return $campaign;
    }
}
