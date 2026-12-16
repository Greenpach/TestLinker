<?php

namespace Database\Factories;

use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Campaign> */
class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'title' => fake()->sentence(4),
            'short_description' => fake()->sentence(),
            'capacity' => 12,
            'duration_days' => 14,
            'status' => 'draft',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'published_at' => in_array($status, ['published', 'recruitment_full', 'in_progress', 'completed', 'suspended'], true) ? now() : null,
        ]);
    }

    public function published(): static
    {
        return $this->status('published');
    }

    /** @param list<string> $platforms */
    public function onPlatforms(array $platforms): static
    {
        return $this->afterCreating(function (Campaign $campaign) use ($platforms) {
            $campaign->platforms()->delete();
            foreach ($platforms as $p) {
                $campaign->platforms()->create(['platform' => $p]);
            }
        });
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Campaign $campaign) {
            if (! $campaign->platforms()->exists()) {
                $campaign->platforms()->create(['platform' => 'android']);
            }
        });
    }
}
