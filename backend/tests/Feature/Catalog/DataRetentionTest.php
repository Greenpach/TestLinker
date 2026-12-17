<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Actions\AnonymizeCampaign;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Models\TestInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Lot 8, décision Q11 : 24 mois après la fin d'une campagne, ses données personnelles sont anonymisées. */
class DataRetentionTest extends TestCase
{
    use RefreshDatabase;

    private function campaignWithData(string $status, array $attributes): Campaign
    {
        $dev = User::factory()->create();
        $app = Application::factory()->create(['owner_id' => $dev->id]);
        $campaign = Campaign::factory()->status($status)->create(['application_id' => $app->id, ...$attributes]);
        DB::table('campaigns')->where('id', $campaign->id)->update(['updated_at' => $attributes['updated_at'] ?? now()]);
        $campaign->platforms()->updateOrCreate(['platform' => 'android'], ['demo_credentials' => 'demo / motdepasse']);

        $candidate = CampaignCandidate::factory()->status('link_sent')->create([
            'campaign_id' => $campaign->id, 'testing_email' => 'testeur@example.com', 'status_reason' => 'note',
        ]);
        TestInvitation::forceCreate([
            'campaign_candidate_id' => $candidate->id, 'test_url' => 'https://play.google.com/apps/testing/x',
            'instructions' => 'Code 1234', 'sent_by' => $dev->id, 'sent_at' => now(),
        ]);
        $participation = DB::table('test_participations')->insertGetId([
            'campaign_candidate_id' => $candidate->id, 'status' => 'validated', 'status_reason' => 'Merci',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('test_reports')->insert([
            'participation_id' => $participation, 'type' => 'bug', 'description' => 'Mon téléphone 0700000000 plante',
            'steps' => 'Ouvrir', 'developer_reply' => 'Corrigé', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $conversation = DB::table('conversations')->insertGetId(['campaign_candidate_id' => $candidate->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('messages')->insert(['conversation_id' => $conversation, 'sender_id' => $dev->id, 'body' => 'Mon WhatsApp : 0700000000', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('disputes')->insert([
            'disputable_type' => 'test_participation', 'disputable_id' => $participation, 'opened_by' => $dev->id,
            'respondent_id' => $candidate->user_id, 'reason' => 'Motif personnel', 'status' => 'resolved', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('sensitive_accesses')->insert([
            'actor_id' => $dev->id, 'action' => 'testing_email.view', 'subject_type' => 'campaign_candidate',
            'subject_id' => $candidate->id, 'ip' => '203.0.113.7', 'created_at' => now(),
        ]);

        return $campaign->fresh();
    }

    public function test_seules_les_campagnes_terminees_depuis_plus_de_24_mois_sont_anonymisees(): void
    {
        $old = $this->campaignWithData('completed', ['completed_at' => now()->subMonths(25)]);
        $oldArchived = $this->campaignWithData('archived', ['completed_at' => null, 'updated_at' => now()->subMonths(30)]);
        $recent = $this->campaignWithData('completed', ['completed_at' => now()->subMonths(23)]);
        $running = $this->campaignWithData('in_progress', ['updated_at' => now()->subMonths(30)]);

        $this->artisan('privacy:anonymize')->expectsOutputToContain('2 campagne(s)')->assertSuccessful();

        $this->assertNotNull($old->fresh()->anonymized_at);
        $this->assertNotNull($oldArchived->fresh()->anonymized_at);
        $this->assertNull($recent->fresh()->anonymized_at);
        $this->assertNull($running->fresh()->anonymized_at);
        $this->assertSame('testeur@example.com', $recent->candidates()->first()->testing_email);

        // Relancer la tâche ne refait rien.
        $this->artisan('privacy:anonymize')->expectsOutputToContain('0 campagne(s)')->assertSuccessful();
    }

    public function test_l_anonymisation_efface_les_donnees_personnelles_et_garde_les_statistiques(): void
    {
        $campaign = $this->campaignWithData('completed', ['completed_at' => now()->subMonths(25), 'completed_count' => 1]);
        $candidate = $campaign->candidates()->first();

        app(AnonymizeCampaign::class)($campaign);

        $candidate->refresh();
        $this->assertSame(AnonymizeCampaign::PLACEHOLDER_EMAIL, $candidate->testing_email);
        $this->assertNull($candidate->status_reason);
        $this->assertSame('link_sent', $candidate->status);

        $invitation = TestInvitation::first();
        $this->assertSame('', $invitation->test_url);
        $this->assertNull($invitation->instructions);
        $this->assertNull($campaign->platforms()->first()->demo_credentials);

        $report = DB::table('test_reports')->first();
        $this->assertSame('', $report->description);
        $this->assertNull($report->steps);
        $this->assertNull($report->developer_reply);
        $this->assertSame('bug', $report->type);

        $this->assertSame('', DB::table('messages')->value('body'));
        $this->assertSame('', DB::table('disputes')->value('reason'));
        $this->assertNull(DB::table('test_participations')->value('status_reason'));
        $this->assertSame('validated', DB::table('test_participations')->value('status'));
        $this->assertNull(DB::table('sensitive_accesses')->value('ip'));

        // La campagne et ses compteurs restent (réputation, statistiques).
        $campaign->refresh();
        $this->assertSame('completed', $campaign->status);
        $this->assertSame(1, $campaign->completed_count);
        $this->assertNotNull($campaign->anonymized_at);
    }

    public function test_la_tache_est_planifiee_chaque_nuit(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('privacy:anonymize')->assertSuccessful();
    }
}
