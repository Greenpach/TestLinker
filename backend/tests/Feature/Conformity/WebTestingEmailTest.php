<?php

namespace Tests\Feature\Conformity;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Lot 9 : l'e-mail de test peut être facultatif pour une campagne uniquement Web (§8.1). */
class WebTestingEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $dev;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->dev = User::factory()->create();
    }

    private function campaign(array $platforms, bool $optional): Campaign
    {
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);
        $campaign = Campaign::factory()->status('published')->onPlatforms([])->create(['application_id' => $app->id]);
        $campaign->platforms()->delete();
        foreach ($platforms as $p) {
            $campaign->platforms()->create(['platform' => $p, 'options' => $p === 'web' && $optional ? ['testing_email_optional' => true] : []]);
        }

        return $campaign->fresh();
    }

    public function test_une_campagne_web_peut_se_passer_de_l_email_de_test(): void
    {
        $campaign = $this->campaign(['web'], true);
        $this->getJson("/api/v1/campaigns/{$campaign->id}")->assertJsonPath('data.testing_email_required', false);

        $this->actingAs(User::factory()->create(), 'web')
            ->postJson("/api/v1/campaigns/{$campaign->id}/candidacies", [])
            ->assertCreated()
            ->assertJsonPath('data.testing_email', null);
    }

    public function test_l_email_reste_obligatoire_sinon(): void
    {
        foreach ([[['web'], false], [['android'], false]] as [$platforms, $optional]) {
            $campaign = $this->campaign($platforms, $optional);
            $this->getJson("/api/v1/campaigns/{$campaign->id}")->assertJsonPath('data.testing_email_required', true);
            $this->actingAs(User::factory()->create(), 'web')
                ->postJson("/api/v1/campaigns/{$campaign->id}/candidacies", [])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['testing_email', 'consent']);
            $this->asVisitor();
        }
    }

    public function test_seule_une_campagne_uniquement_web_peut_rendre_l_email_facultatif(): void
    {
        $app = Application::factory()->platforms(['android', 'web'])->create(['owner_id' => $this->dev->id]);

        $this->actingAs($this->dev, 'web')->postJson('/api/v1/campaigns', [
            'application_id' => $app->id,
            'title' => 'Test',
            'short_description' => 'Court',
            'capacity' => 5,
            'duration_days' => 7,
            'platforms' => [
                ['platform' => 'android'],
                ['platform' => 'web', 'options' => ['testing_email_optional' => true]],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['platforms.1.options.testing_email_optional']);
    }
}
