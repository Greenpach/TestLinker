<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Catalog\Models\Campaign;

/** Anonymise les campagnes terminées ou archivées depuis plus de la durée de conservation (Q11). */
class AnonymizeExpiredCampaigns
{
    public function __construct(private readonly AnonymizeCampaign $anonymize) {}

    public function __invoke(): int
    {
        $limit = now()->subMonths(config('privacy.retention_months'));
        $count = 0;

        Campaign::query()
            ->whereNull('anonymized_at')
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', CampaignStatus::Completed->value)->where('completed_at', '<=', $limit))
                // Une campagne archivée : sa fin est la date de fin du test, sinon celle de l'archivage.
                ->orWhere(fn ($q) => $q->where('status', CampaignStatus::Archived->value)
                    ->where(fn ($q) => $q->where('completed_at', '<=', $limit)
                        ->orWhere(fn ($q) => $q->whereNull('completed_at')->where('updated_at', '<=', $limit)))))
            ->orderBy('id')
            ->each(function (Campaign $campaign) use (&$count) {
                ($this->anonymize)($campaign);
                $count++;
            });

        return $count;
    }
}
