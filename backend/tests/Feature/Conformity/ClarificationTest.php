<?php

namespace Tests\Feature\Conformity;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Notifications\TesterUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Lot 9 : le développeur demande des précisions ; un nouveau rapport y répond (§10.4). */
class ClarificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_demander_des_precisions_puis_repondre_par_un_rapport(): void
    {
        Notification::fake();
        $dev = User::factory()->create();
        $app = Application::factory()->create(['owner_id' => $dev->id]);
        $campaign = Campaign::factory()->status('in_progress')->create(['application_id' => $app->id]);
        $candidate = CampaignCandidate::factory()->status('link_sent')->create(['campaign_id' => $campaign->id]);
        TestParticipation::query()->forceCreate(['campaign_candidate_id' => $candidate->id, 'status' => 'started', 'started_at' => now()]);
        $base = "/api/v1/campaigns/{$campaign->id}/candidates/{$candidate->id}";

        // Seul le propriétaire de la campagne peut demander des précisions.
        $this->actingAs(User::factory()->create(), 'web')->postJson("$base/participation/request-details", ['message' => 'Quel appareil ?'])->assertNotFound();

        $this->asVisitor()->actingAs($dev, 'web')
            ->postJson("$base/participation/request-details", ['message' => 'Sur quel appareil le plantage arrive-t-il ?'])
            ->assertOk()
            ->assertJsonPath('data.participation.status', 'started')
            ->assertJsonPath('data.participation.clarification.message', 'Sur quel appareil le plantage arrive-t-il ?');
        Notification::assertSentTo($candidate->user, TesterUpdate::class, fn ($n) => $n->event === 'clarification_requested');

        $this->asVisitor()->actingAs($candidate->user, 'web')
            ->postJson("/api/v1/me/candidacies/{$candidate->id}/reports", ['type' => 'bug', 'description' => 'Pixel 8, Android 15.'])
            ->assertCreated();
        $this->assertNull($candidate->participation()->first()->clarification_requested_at);
    }
}
