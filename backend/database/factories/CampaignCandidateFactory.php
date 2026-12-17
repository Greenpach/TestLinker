<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CampaignCandidate> */
class CampaignCandidateFactory extends Factory
{
    protected $model = CampaignCandidate::class;

    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory()->published(),
            'user_id' => User::factory(),
            'testing_email' => fake()->unique()->safeEmail(),
            'status' => 'pending',
            'queue_position' => fn (array $a) => (int) CampaignCandidate::query()->where('campaign_id', $a['campaign_id'])->max('queue_position') + 1,
            'consent_at' => now(),
            'applied_at' => now(),
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'selected_at' => in_array($status, ['selected', 'console_added', 'link_sent'], true) ? now() : null,
        ]);
    }
}
