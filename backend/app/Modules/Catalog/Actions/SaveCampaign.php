<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use Illuminate\Support\Facades\DB;

/** Crée ou met à jour une campagne en brouillon, avec ses plateformes et ses pays ciblés. */
class SaveCampaign
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{platform: string, options?: array|null, demo_credentials?: string|null}>  $platforms
     * @param  list<string>|null  $countries
     */
    public function __invoke(Application $application, ?Campaign $campaign, array $data, array $platforms, ?array $countries): Campaign
    {
        return DB::transaction(function () use ($application, $campaign, $data, $platforms, $countries) {
            $campaign ??= new Campaign;
            $campaign->fill($data);
            $campaign->application()->associate($application);
            $campaign->save();

            $campaign->platforms()->delete();
            foreach ($platforms as $item) {
                $campaign->platforms()->create([
                    'platform' => $item['platform'],
                    'options' => array_filter($item['options'] ?? [], fn ($v) => $v !== null && $v !== '' && $v !== []),
                    'demo_credentials' => $item['platform'] === 'web' ? ($item['demo_credentials'] ?? null) : null,
                ]);
            }

            $campaign->syncCountries($countries ?? []);

            return $campaign->load('platforms', 'application.category', 'application.owner.profile');
        });
    }
}
