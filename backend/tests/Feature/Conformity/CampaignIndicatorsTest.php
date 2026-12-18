<?php

namespace Tests\Feature\Conformity;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Models\RewardRecord;
use App\Modules\Testing\Models\TestInvitation;
use App\Modules\Testing\Models\TestParticipation;
use App\Modules\Testing\Models\TestReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lot 9 : indicateurs complémentaires d'une campagne, réservés à son propriétaire (§11.4). */
class CampaignIndicatorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_proprietaire_voit_les_indicateurs_complementaires(): void
    {
        $dev = User::factory()->create();
        $app = Application::factory()->create(['owner_id' => $dev->id]);
        $campaign = Campaign::factory()->status('in_progress')->create(['application_id' => $app->id, 'capacity' => 10]);

        CampaignCandidate::factory()->status('rejected')->create(['campaign_id' => $campaign->id]);
        CampaignCandidate::factory()->status('withdrawn')->create(['campaign_id' => $campaign->id]);

        $statuses = ['started', 'feedback_submitted', 'abandoned'];
        foreach ($statuses as $i => $status) {
            $candidate = CampaignCandidate::factory()->status('link_sent')->create(['campaign_id' => $campaign->id]);
            $invitation = new TestInvitation(['test_url' => 'https://example.com/t', 'instructions' => null]);
            $invitation->forceFill(['campaign_candidate_id' => $candidate->id, 'sent_by' => $dev->id, 'sent_at' => now(), 'viewed_at' => $i === 0 ? now() : null])->save();
            $participation = TestParticipation::query()->forceCreate(['campaign_candidate_id' => $candidate->id, 'status' => $status]);
            if ($status === 'feedback_submitted') {
                $report = new TestReport(['type' => 'bug', 'description' => 'Plantage']);
                $report->forceFill(['participation_id' => $participation->id])->save();
                RewardRecord::query()->forceCreate(['participation_id' => $participation->id, 'amount' => 5, 'currency' => 'EUR', 'status' => 'paid_declared']);
            }
        }

        $this->actingAs($dev, 'web')->getJson("/api/v1/campaigns/{$campaign->id}")
            ->assertOk()
            ->assertJsonPath('data.owner.details', [
                'rejected' => 1,
                'withdrawn' => 1,
                'links_viewed' => 1,
                'in_progress' => 2,
                'abandoned' => 1,
                'reports' => 1,
                'rewards_due' => 0,
                'rewards_paid_declared' => 1,
                'rewards_received' => 0,
                'rewards_contested' => 0,
            ]);

        // Un visiteur ne voit aucun indicateur réservé.
        $this->asVisitor()->getJson("/api/v1/campaigns/{$campaign->id}")->assertJsonMissingPath('data.owner');
    }
}
