<?php

namespace Tests\Feature\Rewards;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Support\Reputation;
use App\Modules\Identity\Models\Role;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Rewards\Models\Dispute;
use App\Modules\Rewards\Notifications\RewardUpdate;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Lot 5 : récompenses déclaratives et litiges. « Payé » n'est jamais automatique : le développeur déclare,
 * le testeur confirme ou conteste, et un modérateur tranche les litiges.
 */
class RewardsAndDisputesTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://play.google.com/apps/testing/com.exemple.app';

    private User $dev;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->dev = User::factory()->create();
        $this->moderator = User::factory()->create();
        $this->moderator->roles()->attach(Role::where('name', Role::MODERATOR)->first());
    }

    private function as(User $user): static
    {
        return $this->asVisitor()->actingAs($user, 'web');
    }

    private function campaign(bool $reward = true): Campaign
    {
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);

        return Campaign::factory()->status('published')->create([
            'application_id' => $app->id, 'capacity' => 3,
            'reward_enabled' => $reward,
            'reward_amount' => $reward ? 2000 : null,
            'reward_currency' => $reward ? 'XOF' : null,
            'reward_conditions' => $reward ? 'Tester 14 jours.' : null,
            'reward_payment_method' => $reward ? 'Mobile Money' : null,
            'reward_payment_delay_days' => $reward ? 7 : null,
        ]);
    }

    private function owner(Campaign $campaign, CampaignCandidate $candidate, string $path, array $data = [], ?User $as = null): TestResponse
    {
        return $this->as($as ?? $this->dev)->postJson("/api/v1/campaigns/{$campaign->id}/candidates/{$candidate->id}/$path", $data);
    }

    private function tester(CampaignCandidate $candidate, string $method, string $path, array $data = [], ?User $as = null): TestResponse
    {
        return $this->as($as ?? $candidate->user)->json($method, "/api/v1/me/candidacies/{$candidate->id}/$path", $data);
    }

    /** Testeur sélectionné, lien envoyé, test commencé puis terminé (déclarations). */
    private function completed(Campaign $campaign): CampaignCandidate
    {
        $candidate = CampaignCandidate::factory()->status('selected')->create(['campaign_id' => $campaign->id, 'testing_email' => 'testeur@example.com']);
        $this->owner($campaign, $candidate, 'console-added')->assertOk();
        $this->owner($campaign, $candidate, 'test-link', ['test_url' => self::URL])->assertOk()
            ->assertJsonPath('data.participation.reward.status', $campaign->reward_enabled ? 'announced' : null);
        $this->tester($candidate, 'POST', 'participation/start')->assertOk();
        $this->tester($candidate, 'POST', 'participation/complete')->assertOk();

        return $candidate->fresh();
    }

    private function validated(Campaign $campaign): CampaignCandidate
    {
        $candidate = $this->completed($campaign);
        $this->owner($campaign, $candidate, 'participation/validate')->assertOk()
            ->assertJsonPath('data.participation.reward.status', 'due');

        return $candidate;
    }

    // --- Récompenses -----------------------------------------------------

    public function test_parcours_complet_annoncee_due_payee_declaree_recue(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->validated($campaign);

        // Le testeur ne peut pas confirmer une récompense que le développeur n'a pas déclarée payée.
        $this->tester($candidate, 'POST', 'reward/received')->assertUnprocessable();

        $this->owner($campaign, $candidate, 'reward/paid', ['note' => 'Réf. MM-1234'])->assertOk()
            ->assertJsonPath('data.participation.reward.status', 'paid_declared')
            ->assertJsonPath('data.participation.reward.amount', '2000.00')
            ->assertJsonPath('data.participation.reward.currency', 'XOF')
            ->assertJsonPath('data.participation.reward.payment_note', 'Réf. MM-1234');
        Notification::assertSentTo($candidate->user, RewardUpdate::class, fn (RewardUpdate $n) => $n->event === 'reward.paid_declared');

        // « Payé » reste une déclaration : seule la confirmation du testeur clôt la récompense.
        $this->tester($candidate, 'GET', '')->assertOk()->assertJsonPath('data.participation.reward.status', 'paid_declared');
        $this->tester($candidate, 'POST', 'reward/received')->assertOk()
            ->assertJsonPath('data.participation.reward.status', 'received');
        Notification::assertSentTo($this->dev, RewardUpdate::class, fn (RewardUpdate $n) => $n->event === 'reward.received');

        $this->assertDatabaseHas('status_histories', ['entity_type' => 'reward_record', 'from_status' => 'paid_declared', 'to_status' => 'received', 'actor_id' => $candidate->user_id]);
    }

    public function test_pas_de_paiement_declare_avant_la_validation_ni_sans_recompense(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->completed($campaign);
        $this->owner($campaign, $candidate, 'reward/paid')->assertUnprocessable();

        $without = $this->campaign(reward: false);
        $other = $this->completed($without);
        $this->owner($without, $other, 'participation/validate')->assertOk()->assertJsonPath('data.participation.reward', null);
        $this->owner($without, $other, 'reward/paid')->assertUnprocessable();
    }

    public function test_seuls_le_developpeur_et_le_testeur_concernes_agissent_sur_la_recompense(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->validated($campaign);
        $stranger = User::factory()->create();

        $this->owner($campaign, $candidate, 'reward/paid', as: $stranger)->assertNotFound();
        $this->owner($campaign, $candidate, 'reward/paid', as: $candidate->user)->assertNotFound();
        $this->owner($campaign, $candidate, 'reward/paid')->assertOk();
        $this->tester($candidate, 'POST', 'reward/received', as: $stranger)->assertNotFound();
        $this->tester($candidate, 'POST', 'reward/received', as: $this->dev)->assertNotFound();
    }

    public function test_le_retrait_du_testeur_annule_la_recompense_annoncee_et_compte_comme_abandon(): void
    {
        $campaign = $this->campaign();
        $candidate = CampaignCandidate::factory()->status('selected')->create(['campaign_id' => $campaign->id, 'testing_email' => 't@example.com']);
        $this->owner($campaign, $candidate, 'console-added')->assertOk();
        $this->owner($campaign, $candidate, 'test-link', ['test_url' => self::URL])->assertOk();

        $this->as($candidate->user)->postJson("/api/v1/me/candidacies/{$candidate->id}/withdraw")->assertOk()
            ->assertJsonPath('data.participation.reward.status', 'cancelled');
        $this->assertDatabaseHas('test_participations', ['campaign_candidate_id' => $candidate->id, 'abandoned_by_tester' => true]);
    }

    public function test_une_annulation_de_selection_ne_compte_pas_comme_abandon_du_testeur(): void
    {
        $campaign = $this->campaign();
        $candidate = CampaignCandidate::factory()->status('selected')->create(['campaign_id' => $campaign->id, 'testing_email' => 't@example.com']);
        $this->owner($campaign, $candidate, 'console-added')->assertOk();
        $this->owner($campaign, $candidate, 'test-link', ['test_url' => self::URL])->assertOk();
        $this->owner($campaign, $candidate, 'deselect', ['reason' => 'Plus besoin'])->assertOk();

        $this->assertDatabaseHas('test_participations', ['campaign_candidate_id' => $candidate->id, 'status' => 'abandoned', 'abandoned_by_tester' => false]);
        $this->assertDatabaseHas('reward_records', ['status' => 'cancelled']);
    }

    // --- Litige sur une récompense -------------------------------------------

    public function test_reception_contestee_ouvre_un_litige_que_le_moderateur_tranche(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->validated($campaign);
        $this->owner($campaign, $candidate, 'reward/paid')->assertOk();

        $this->tester($candidate, 'POST', 'reward/contest')->assertUnprocessable(); // motif obligatoire
        $this->tester($candidate, 'POST', 'reward/contest', ['reason' => 'Rien reçu sur mon compte.'])->assertOk()
            ->assertJsonPath('data.participation.reward.status', 'contested')
            ->assertJsonPath('data.participation.dispute.kind', 'reward')
            ->assertJsonPath('data.participation.dispute.opened_by_me', true)
            ->assertJsonPath('data.participation.dispute.can_withdraw', true);
        Notification::assertSentTo($this->dev, RewardUpdate::class, fn (RewardUpdate $n) => $n->event === 'reward.contested');

        $dispute = Dispute::firstOrFail();
        // Le développeur répond ; le testeur ne peut pas répondre à son propre litige.
        $this->as($candidate->user)->postJson("/api/v1/disputes/{$dispute->id}/respond", ['response' => 'x'])->assertNotFound();
        $this->as($this->dev)->postJson("/api/v1/disputes/{$dispute->id}/respond", ['response' => 'Envoyé le 10/12, réf. MM-1234.'])->assertOk()
            ->assertJsonPath('data.response', 'Envoyé le 10/12, réf. MM-1234.');

        // File des modérateurs.
        $this->as($this->moderator)->getJson('/api/v1/moderation/disputes')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.kind', 'reward')->assertJsonPath('data.0.opened_by', 'tester');
        $this->as($this->moderator)->postJson("/api/v1/moderation/disputes/{$dispute->id}/resolve", ['outcome' => 'in_favor_of_opener'])->assertUnprocessable();
        $this->as($this->moderator)->postJson("/api/v1/moderation/disputes/{$dispute->id}/resolve", [
            'outcome' => 'in_favor_of_opener', 'resolution' => 'Aucune preuve de paiement fournie.',
        ])->assertOk()->assertJsonPath('data.status', 'resolved')->assertJsonPath('data.reward.status', 'due');

        // Le paiement est à refaire : la récompense redevient due, le développeur peut de nouveau déclarer.
        $this->owner($campaign, $candidate, 'reward/paid')->assertOk()->assertJsonPath('data.participation.reward.status', 'paid_declared');
        Notification::assertSentTo($candidate->user, RewardUpdate::class, fn (RewardUpdate $n) => $n->event === 'dispute.resolved');
        // Un litige clos ne se tranche pas deux fois.
        $this->as($this->moderator)->postJson("/api/v1/moderation/disputes/{$dispute->id}/resolve", [
            'outcome' => 'in_favor_of_respondent', 'resolution' => 'x',
        ])->assertUnprocessable();
    }

    public function test_le_testeur_peut_retirer_sa_contestation_la_recompense_est_alors_recue(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->validated($campaign);
        $this->owner($campaign, $candidate, 'reward/paid')->assertOk();
        $this->tester($candidate, 'POST', 'reward/contest', ['reason' => 'Pas encore reçu.'])->assertOk();
        $dispute = Dispute::firstOrFail();

        $this->as($this->dev)->postJson("/api/v1/disputes/{$dispute->id}/withdraw")->assertNotFound();
        $this->as($candidate->user)->postJson("/api/v1/disputes/{$dispute->id}/withdraw")->assertOk()
            ->assertJsonPath('data.status', 'withdrawn');
        $this->tester($candidate, 'GET', '')->assertJsonPath('data.participation.reward.status', 'received');
    }

    // --- Litige sur une participation ---------------------------------------------

    public function test_participation_contestee_le_moderateur_donne_raison_au_testeur(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->completed($campaign);
        $this->owner($campaign, $candidate, 'participation/contest', ['reason' => 'Aucun rapport envoyé.'])->assertOk()
            ->assertJsonPath('data.participation.status', 'disputed')
            ->assertJsonPath('data.participation.dispute.kind', 'participation')
            ->assertJsonPath('data.participation.reward.status', 'announced');
        $dispute = Dispute::firstOrFail();
        $this->tester($candidate, 'GET', '')->assertJsonPath('data.participation.dispute.can_respond', true);
        $this->as($candidate->user)->postJson("/api/v1/disputes/{$dispute->id}/respond", ['response' => 'J\'ai testé 14 jours.'])->assertOk();

        $this->as($this->moderator)->getJson("/api/v1/moderation/disputes/{$dispute->id}")->assertOk()
            ->assertJsonPath('data.opened_by', 'developer')
            ->assertJsonPath('data.response', 'J\'ai testé 14 jours.')
            ->assertJsonMissingPath('data.testing_email');
        $this->as($this->moderator)->postJson("/api/v1/moderation/disputes/{$dispute->id}/resolve", [
            'outcome' => 'in_favor_of_respondent', 'resolution' => 'Le testeur a bien participé.',
        ])->assertOk()->assertJsonPath('data.participation.status', 'validated')->assertJsonPath('data.reward.status', 'due');
    }

    public function test_participation_contestee_le_moderateur_donne_raison_au_developpeur(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->completed($campaign);
        $this->owner($campaign, $candidate, 'participation/contest', ['reason' => 'Jamais installé.'])->assertOk();
        $dispute = Dispute::firstOrFail();

        $this->as($this->moderator)->postJson("/api/v1/moderation/disputes/{$dispute->id}/resolve", [
            'outcome' => 'in_favor_of_opener', 'resolution' => 'Aucune trace de test.',
        ])->assertOk()->assertJsonPath('data.participation.status', 'rejected')->assertJsonPath('data.reward.status', 'cancelled');
        $this->assertSame(1, Reputation::for($candidate->user)['counts']['disputes_lost']);
    }

    public function test_le_developpeur_retire_sa_contestation_la_participation_est_validee(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->completed($campaign);
        $this->owner($campaign, $candidate, 'participation/contest', ['reason' => 'Erreur.'])->assertOk();
        $dispute = Dispute::firstOrFail();

        $this->as($this->dev)->postJson("/api/v1/disputes/{$dispute->id}/withdraw")->assertOk();
        $this->tester($candidate, 'GET', '')->assertJsonPath('data.participation.status', 'validated')
            ->assertJsonPath('data.participation.reward.status', 'due');
    }

    public function test_litiges_proteges_des_autres_membres_et_des_parties_cote_moderation(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->completed($campaign);
        $this->owner($campaign, $candidate, 'participation/contest', ['reason' => 'x'])->assertOk();
        $dispute = Dispute::firstOrFail();
        $stranger = User::factory()->create();

        $this->as($stranger)->postJson("/api/v1/disputes/{$dispute->id}/respond", ['response' => 'x'])->assertNotFound();
        $this->as($stranger)->getJson('/api/v1/moderation/disputes')->assertForbidden();
        $this->as($this->dev)->postJson("/api/v1/moderation/disputes/{$dispute->id}/resolve", ['outcome' => 'in_favor_of_opener', 'resolution' => 'x'])->assertForbidden();

        // Un modérateur partie au litige ne peut pas le trancher.
        $this->dev->roles()->attach(Role::where('name', Role::MODERATOR)->first());
        $this->as($this->dev->fresh())->postJson("/api/v1/moderation/disputes/{$dispute->id}/resolve", ['outcome' => 'in_favor_of_opener', 'resolution' => 'x'])->assertUnprocessable();
    }

    public function test_le_moderateur_voit_l_email_de_test_sur_un_litige_et_l_acces_est_journalise(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->completed($campaign);
        $this->owner($campaign, $candidate, 'participation/contest', ['reason' => 'x'])->assertOk();
        $dispute = Dispute::firstOrFail();

        $this->as($this->moderator)->getJson("/api/v1/moderation/disputes/{$dispute->id}/testing-email")->assertOk()
            ->assertJsonPath('data.testing_email', 'testeur@example.com');
        $this->assertDatabaseHas('sensitive_accesses', ['actor_id' => $this->moderator->id, 'action' => 'testing_email.view_dispute', 'subject_id' => $candidate->id]);
    }
}
