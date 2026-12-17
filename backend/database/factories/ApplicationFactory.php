<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Application> */
class ApplicationFactory extends Factory
{
    protected $model = Application::class;

    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'category_id' => fn () => Category::query()->value('id') ?? Category::create(['slug' => 'other', 'name_fr' => 'Autre', 'name_en' => 'Other'])->id,
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'public_url' => null,
        ];
    }

    /** @param list<string> $platforms */
    public function platforms(array $platforms): static
    {
        return $this->afterCreating(fn (Application $app) => $app->syncPlatforms($platforms));
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Application $app) {
            if ($app->platforms() === []) {
                $app->syncPlatforms(['android']);
            }
        });
    }
}
