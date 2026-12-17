<?php

namespace Tests\Feature\Community;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Notifications\MessageReceived;
use App\Modules\Community\Support\Reputation;
use App\Modules\Identity\Models\Profile;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Models\TestParticipation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Lot 5 : messagerie (Q9), blocage, signalements et réputation publique (Q16). */
class CommunityTest extends TestCase
{
    use RefreshDatabase;

    private User $dev;

    private Campaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->dev = $this->member('devone');
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);
        $this->campaign = Campaign::factory()->status('published')->create(['application_id' => $app->id]);
    }

    private function member(string $username): User
    {
        $user = User::factory()->create();
        Profile::query()->where('user_id', $user->id)->firstOrFail()->forceFill(['username' => $username])->save();

        return $user->fresh();
    }

    private function as(User $user): static
    {
        return $this->asVisitor()->actingAs($user, 'web');
    }

    private function candidate(?User $user = null): CampaignCandidate
    {
        return CampaignCandidate::factory()->status('pending')->create([
            'campaign_id' => $this->campaign->id,
            'user_id' => ($user ?? $this->member('tester'.fake()->unique()->numberBetween(1, 9999)))->id,
        ]);
    }

    private function open(User $as, CampaignCandidate $candidate): int
    {
        return $this->as($as)->postJson('/api/v1/conversations', ['candidate_id' => $candidate->id])->assertOk()->json('data.id');
    }

    // --- Messagerie ---------------------------------------------------------

    public function test_le_developpeur_et_son_candidat_echangent_des_messages(): void
    {
        $tester = $this->member('alice');
        $candidate = $this->candidate($tester);

        $id = $this->open($this->dev, $candidate);
        // Le candidat retrouve la même conversation.
        $this->assertSame($id, $this->open($tester, $candidate));

        $this->as($this->dev)->postJson("/api/v1/conversations/$id/messages", ['body' => '<b>Bonjour</b>, quel appareil ?'])
            ->assertCreated()->assertJsonPath('data.mine', true)->assertJsonPath('data.body', '<b>Bonjour</b>, quel appareil ?');
        $this->as($this->dev)->postJson("/api/v1/conversations/$id/messages", ['body' => 'Encore une question'])->assertCreated();
        // Une seule notification tant que le destinataire n'a pas lu.
        Notification::assertSentToTimes($tester, MessageReceived::class, 1);

        $this->as($tester)->getJson('/api/v1/me/conversations/unread-count')->assertOk()->assertJsonPath('data.count', 1);
        $this->as($tester)->getJson('/api/v1/me/conversations')->assertOk()
            ->assertJsonPath('data.0.unread_count', 2)
            ->assertJsonPath('data.0.my_role', 'tester')
            ->assertJsonPath('data.0.other.username', 'devone')
            ->assertJsonPath('data.0.campaign.id', $this->campaign->id);

        $this->as($tester)->getJson("/api/v1/conversations/$id")->assertOk()
            ->assertJsonCount(2, 'messages')->assertJsonPath('messages.0.mine', false)
            ->assertJsonPath('data.unread_count', 0);
        $this->as($tester)->getJson('/api/v1/me/conversations/unread-count')->assertJsonPath('data.count', 0);

        $this->as($tester)->postJson("/api/v1/conversations/$id/messages", ['body' => 'Un Pixel 8.'])->assertCreated();
        Notification::assertSentToTimes($this->dev, MessageReceived::class, 1);
    }

    public function test_messagerie_reservee_au_developpeur_et_a_ses_candidats(): void
    {
        $candidate = $this->candidate();
        $stranger = $this->member('intrus');

        $this->as($stranger)->postJson('/api/v1/conversations', ['candidate_id' => $candidate->id])->assertNotFound();
        $id = $this->open($this->dev, $candidate);
        $this->as($stranger)->getJson("/api/v1/conversations/$id")->assertNotFound();
        $this->as($stranger)->postJson("/api/v1/conversations/$id/messages", ['body' => 'Spam'])->assertNotFound();
        $this->as($stranger)->getJson('/api/v1/me/conversations')->assertOk()->assertJsonCount(0, 'data');
        $this->asVisitor()->getJson('/api/v1/me/conversations')->assertUnauthorized();
    }

    public function test_message_vide_ou_trop_long_refuse(): void
    {
        $id = $this->open($this->dev, $this->candidate());
        $this->as($this->dev)->postJson("/api/v1/conversations/$id/messages", ['body' => '   '])->assertUnprocessable();
        $this->as($this->dev)->postJson("/api/v1/conversations/$id/messages", ['body' => str_repeat('a', 2001)])->assertUnprocessable();
    }

    // --- Blocage --------------------------------------------------------------

    public function test_un_blocage_empeche_les_messages_dans_les_deux_sens(): void
    {
        $tester = $this->member('bob');
        $candidate = $this->candidate($tester);
        $id = $this->open($this->dev, $candidate);

        $this->as($tester)->postJson('/api/v1/me/blocks', ['username' => 'DevOne'])->assertCreated();
        $this->as($tester)->postJson('/api/v1/me/blocks', ['username' => 'devone'])->assertOk(); // déjà bloqué
        $this->as($tester)->getJson('/api/v1/me/blocks')->assertOk()->assertJsonPath('data.0.username', 'devone');

        $this->as($this->dev)->postJson("/api/v1/conversations/$id/messages", ['body' => 'Bonjour'])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->as($tester)->postJson("/api/v1/conversations/$id/messages", ['body' => 'Bonjour'])->assertUnprocessable();
        $this->as($this->dev)->getJson("/api/v1/conversations/$id")->assertOk()->assertJsonPath('data.blocked', true);

        $this->as($tester)->deleteJson('/api/v1/me/blocks/devone')->assertOk();
        $this->as($this->dev)->postJson("/api/v1/conversations/$id/messages", ['body' => 'Bonjour'])->assertCreated();
    }

    public function test_on_ne_se_bloque_pas_soi_meme_et_un_inconnu_renvoie_404(): void
    {
        $this->as($this->dev)->postJson('/api/v1/me/blocks', ['username' => 'devone'])->assertUnprocessable();
        $this->as($this->dev)->postJson('/api/v1/me/blocks', ['username' => 'personne'])->assertNotFound();
    }

    // --- Signalements ----------------------------------------------------------

    public function test_signaler_un_membre_une_campagne_ou_un_message_recu(): void
    {
        $tester = $this->member('carla');
        $candidate = $this->candidate($tester);
        $id = $this->open($this->dev, $candidate);
        $messageId = $this->as($this->dev)->postJson("/api/v1/conversations/$id/messages", ['body' => 'Payez 10 € pour participer'])->json('data.id');

        $this->as($tester)->postJson('/api/v1/reports', ['type' => 'message', 'id' => (string) $messageId, 'reason' => 'scam'])->assertCreated();
        $this->as($tester)->postJson('/api/v1/reports', ['type' => 'message', 'id' => (string) $messageId, 'reason' => 'scam'])->assertOk();
        $this->as($tester)->postJson('/api/v1/reports', ['type' => 'user', 'id' => 'devone', 'reason' => 'abuse', 'details' => 'Demande de paiement'])->assertCreated();
        $this->as($tester)->postJson('/api/v1/reports', ['type' => 'campaign', 'id' => (string) $this->campaign->id, 'reason' => 'inappropriate'])->assertCreated();
        $this->assertDatabaseCount('reports', 3);
        $this->assertDatabaseHas('reports', ['reportable_type' => 'message', 'reportable_id' => $messageId, 'status' => 'open']);

        // Son propre message, un message d'une autre conversation, soi-même : refusés.
        $this->as($this->dev)->postJson('/api/v1/reports', ['type' => 'message', 'id' => (string) $messageId, 'reason' => 'spam'])->assertNotFound();
        $this->as($this->member('dora'))->postJson('/api/v1/reports', ['type' => 'message', 'id' => (string) $messageId, 'reason' => 'spam'])->assertNotFound();
        $this->as($tester)->postJson('/api/v1/reports', ['type' => 'user', 'id' => 'carla', 'reason' => 'spam'])->assertUnprocessable();
        $this->as($tester)->postJson('/api/v1/reports', ['type' => 'user', 'id' => 'devone', 'reason' => 'nimporte'])->assertUnprocessable();
    }

    // --- Réputation --------------------------------------------------------------

    public function test_reputation_publique_selon_la_formule(): void
    {
        $tester = $this->member('emma');
        $tester->forceFill(['created_at' => now()->subMonths(3)->subDay()])->save();

        $this->getJson('/api/v1/profiles/emma')->assertOk()
            ->assertJsonPath('data.reputation.score', 53)
            ->assertJsonPath('data.reputation.points.months', 3)
            ->assertJsonPath('data.stats.tests_completed', 0)
            ->assertJsonMissingPath('data.email');

        $reputation = Reputation::for($tester);
        $this->assertSame(['base' => 50, 'tests_validated' => 0, 'tests_with_reports' => 0, 'months' => 3, 'abandons' => 0, 'disputes_lost' => 0], $reputation['points']);
    }

    public function test_la_note_reste_bornee_entre_0_et_100(): void
    {
        $tester = $this->member('fred');
        // Six abandons décidés par le testeur : 50 − 60 = −10, ramené à 0.
        foreach (range(1, 6) as $i) {
            $app = Application::factory()->create(['owner_id' => $this->dev->id]);
            $campaign = Campaign::factory()->status('published')->create(['application_id' => $app->id]);
            $candidate = CampaignCandidate::factory()->status('withdrawn')->create(['campaign_id' => $campaign->id, 'user_id' => $tester->id]);
            (new TestParticipation)->forceFill([
                'campaign_candidate_id' => $candidate->id, 'status' => 'abandoned', 'abandoned_at' => now(), 'abandoned_by_tester' => true,
            ])->save();
        }

        $this->assertSame(0, Reputation::for($tester)['score']);
    }
}
