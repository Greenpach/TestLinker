<?php

namespace Tests\Feature\Recruitment;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Identity\Models\Device;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Recruitment\Notifications\CandidacyReceived;
use App\Modules\Recruitment\Notifications\CandidacyStatusChanged;
use App\Modules\Recruitment\Notifications\SpotFreed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Lot 3 : candidatures, sélection, capacité, liste d'attente, retrait (§5, §6, décisions Q1 à Q3).
 */
class RecruitmentTest extends TestCase
{
    use RefreshDatabase;

    private User $dev;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->dev = User::factory()->create();
    }

    /** Change de membre connecté entre deux requêtes d'un même test. */
    private function as(User $user): static
    {
        return $this->asVisitor()->actingAs($user, 'web');
    }

    private function campaign(array $attributes = [], string $status = 'published'): Campaign
    {
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);

        return Campaign::factory()->status($status)->create(['application_id' => $app->id, 'capacity' => 2, ...$attributes]);
    }

    private function apply(Campaign $campaign, ?User $member = null, array $data = []): TestResponse
    {
        $member ??= User::factory()->create();

        return $this->as($member)->postJson("/api/v1/campaigns/{$campaign->id}/candidacies", [
            'testing_email' => 'testeur@example.com',
            'consent' => true,
            ...$data,
        ]);
    }

    private function candidate(Campaign $campaign, string $status = 'pending'): CampaignCandidate
    {
        return CampaignCandidate::factory()->status($status)->create(['campaign_id' => $campaign->id]);
    }

    private function decide(Campaign $campaign, CampaignCandidate $candidate, string $action, array $data = []): TestResponse
    {
        return $this->as($this->dev)->postJson("/api/v1/campaigns/{$campaign->id}/candidates/{$candidate->id}/$action", $data);
    }

    // --- Candidater -------------------------------------------------------

    public function test_un_membre_candidate_avec_un_email_de_test_chiffre_et_son_consentement(): void
    {
        $campaign = $this->campaign();
        $member = User::factory()->create();

        $this->apply($campaign, $member, ['testing_email' => 'mon-test@example.com'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.queue_position', 1)
            ->assertJsonPath('data.testing_email', 'mon-test@example.com');

        $raw = DB::table('campaign_candidates')->first();
        $this->assertNotSame('mon-test@example.com', $raw->testing_email, 'L\'e-mail de test doit être chiffré en base.');
        $this->assertNotNull($raw->consent_at);
        $this->assertSame(1, $campaign->fresh()->applications_count);
        $this->assertDatabaseHas('status_histories', ['entity_type' => 'campaign_candidate', 'to_status' => 'pending', 'actor_id' => $member->id]);
        Notification::assertSentTo($this->dev, CandidacyReceived::class);
    }

    public function test_le_consentement_et_un_email_valide_sont_obligatoires(): void
    {
        $this->apply($this->campaign(), null, ['consent' => false, 'testing_email' => 'pas-un-email'])
            ->assertUnprocessable()->assertJsonValidationErrors(['consent', 'testing_email']);
        $this->assertDatabaseCount('campaign_candidates', 0);
    }

    public function test_un_visiteur_ne_peut_pas_candidater(): void
    {
        $campaign = $this->campaign();
        $this->postJson("/api/v1/campaigns/{$campaign->id}/candidacies", ['testing_email' => 'a@example.com', 'consent' => true])
            ->assertUnauthorized();
    }

    public function test_un_email_de_compte_verifie_est_obligatoire(): void
    {
        $this->apply($this->campaign(), User::factory()->unverified()->create())
            ->assertUnprocessable()->assertJsonValidationErrors('candidacy');
    }

    public function test_on_ne_candidate_pas_a_sa_propre_campagne(): void
    {
        $this->apply($this->campaign(), $this->dev)->assertUnprocessable()->assertJsonValidationErrors('candidacy');
    }

    public function test_une_double_candidature_est_bloquee(): void
    {
        $campaign = $this->campaign();
        $member = User::factory()->create();

        $this->apply($campaign, $member)->assertCreated();
        $this->apply($campaign, $member)->assertUnprocessable()->assertJsonValidationErrors('candidacy');
        $this->assertDatabaseCount('campaign_candidates', 1);
    }

    public function test_une_campagne_fermee_ou_hors_delai_refuse_les_candidatures(): void
    {
        $this->apply($this->campaign([], 'draft'))->assertNotFound();
        $this->apply($this->campaign([], 'in_progress'))->assertUnprocessable()->assertJsonValidationErrors('candidacy');
        $this->apply($this->campaign(['apply_deadline' => now()->subDay()]))->assertUnprocessable()->assertJsonValidationErrors('candidacy');
    }

    public function test_un_membre_hors_des_pays_cibles_ne_peut_pas_candidater(): void
    {
        $campaign = $this->campaign();
        $campaign->syncCountries(['CI', 'SN']);

        $this->apply($campaign, User::factory()->create(['country_code' => 'FR']))->assertUnprocessable()->assertJsonValidationErrors('candidacy');
        $this->apply($campaign, User::factory()->create(['country_code' => 'CI']))->assertCreated();
    }

    public function test_l_appareil_choisi_doit_appartenir_au_candidat(): void
    {
        $campaign = $this->campaign();
        $member = User::factory()->create();
        $other = Device::factory()->create();
        $mine = Device::factory()->create(['user_id' => $member->id]);

        $this->apply($campaign, $member, ['device_id' => $other->id])->assertUnprocessable()->assertJsonValidationErrors('device_id');
        $this->apply($campaign, $member, ['device_id' => $mine->id])->assertCreated()->assertJsonPath('data.device.kind', $mine->kind);
    }

    // --- Sélection et capacité ----------------------------------------------

    public function test_le_developpeur_selectionne_un_candidat(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->candidate($campaign);

        $this->decide($campaign, $candidate, 'select')->assertOk()->assertJsonPath('data.status', 'selected');

        $this->assertSame(1, $campaign->fresh()->selected_count);
        $this->assertNotNull($candidate->fresh()->selected_at);
        Notification::assertSentTo($candidate->user, CandidacyStatusChanged::class, fn ($n) => $n->event === 'selected');
    }

    public function test_la_capacite_n_est_jamais_depassee_et_la_campagne_passe_complete(): void
    {
        $campaign = $this->campaign(['capacity' => 1]);
        [$a, $b] = [$this->candidate($campaign), $this->candidate($campaign)];

        $this->decide($campaign, $a, 'select')->assertOk();

        // Q1 : les candidatures non traitées passent en liste d'attente, dans leur ordre d'arrivée.
        $this->assertSame('recruitment_full', $campaign->fresh()->status);
        $this->assertSame('waitlisted', $b->fresh()->status);

        $this->decide($campaign, $b, 'select')->assertStatus(409)->assertJsonPath('code', 'capacity_reached');
        $this->assertSame(1, $campaign->candidates()->active()->count());
    }

    public function test_une_nouvelle_candidature_sur_une_campagne_complete_va_en_liste_d_attente(): void
    {
        $campaign = $this->campaign(['capacity' => 1]);
        $this->candidate($campaign, 'selected');
        $campaign->forceFill(['status' => 'recruitment_full'])->save();

        $this->apply($campaign)->assertCreated()->assertJsonPath('data.status', 'waitlisted')->assertJsonPath('data.queue_position', 2);
        $this->assertSame(1, $campaign->fresh()->waitlisted_count);

        // Sans liste d'attente, une campagne complète n'accepte plus de candidatures.
        $campaign->forceFill(['waitlist_enabled' => false])->save();
        $this->apply($campaign)->assertUnprocessable()->assertJsonValidationErrors('candidacy');
    }

    public function test_refuser_une_candidature_en_attente(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->candidate($campaign);

        $this->decide($campaign, $candidate, 'reject', ['reason' => 'Appareil non ciblé'])
            ->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.reason', 'Appareil non ciblé');
        Notification::assertSentTo($candidate->user, CandidacyStatusChanged::class, fn ($n) => $n->event === 'rejected');

        // Un refus ne se transforme pas directement en sélection.
        $this->decide($campaign, $candidate, 'select')->assertUnprocessable();
    }

    // --- Désélection, retrait, retour sur un refus --------------------------------

    public function test_annuler_une_selection_exige_un_motif_et_libere_la_place_sans_promotion(): void
    {
        $campaign = $this->campaign(['capacity' => 1]);
        $selected = $this->candidate($campaign);
        $waiting = $this->candidate($campaign);
        $this->decide($campaign, $selected, 'select')->assertOk();

        $this->decide($campaign, $selected, 'deselect')->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->decide($campaign, $selected, 'deselect', ['reason' => 'Ne correspond pas au profil'])
            ->assertOk()->assertJsonPath('data.status', 'rejected');

        $this->assertSame('published', $campaign->fresh()->status);
        $this->assertSame(0, $campaign->fresh()->selected_count);
        $this->assertSame('waitlisted', $waiting->fresh()->status, 'Aucune promotion automatique.');
        Notification::assertSentTo($selected->user, CandidacyStatusChanged::class, fn ($n) => $n->event === 'deselected');
        Notification::assertSentTo($this->dev, SpotFreed::class, fn ($n) => ! $n->byCandidate);
    }

    public function test_le_candidat_selectionne_se_retire_et_le_developpeur_est_prevenu(): void
    {
        $campaign = $this->campaign(['capacity' => 1]);
        $candidate = $this->candidate($campaign);
        $this->decide($campaign, $candidate, 'select')->assertOk();

        $this->as($candidate->user)->postJson("/api/v1/me/candidacies/{$candidate->id}/withdraw")
            ->assertOk()->assertJsonPath('data.status', 'withdrawn');
        $this->postJson("/api/v1/me/candidacies/{$candidate->id}/withdraw")->assertUnprocessable();

        $this->assertSame('published', $campaign->fresh()->status);
        $this->assertNotNull($candidate->fresh()->withdrawn_at);
        Notification::assertSentTo($this->dev, SpotFreed::class, fn ($n) => $n->byCandidate);
    }

    public function test_revenir_sur_un_refus_remet_en_liste_d_attente_a_la_position_d_origine(): void
    {
        $campaign = $this->campaign();
        $this->candidate($campaign);
        $candidate = $this->candidate($campaign);
        $this->candidate($campaign);
        $this->decide($campaign, $candidate, 'reject')->assertOk();

        $this->decide($campaign, $candidate, 'restore')->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->decide($campaign, $candidate, 'restore', ['reason' => 'Erreur de ma part'])
            ->assertOk()->assertJsonPath('data.status', 'waitlisted')->assertJsonPath('data.queue_position', 2);
        Notification::assertSentTo($candidate->user, CandidacyStatusChanged::class, fn ($n) => $n->event === 'restored');
    }

    // --- Accès et confidentialité (IDOR → 404) -----------------------------------

    public function test_seul_le_proprietaire_voit_et_traite_les_candidats_sans_voir_l_email(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->candidate($campaign);
        $stranger = User::factory()->create();

        $this->as($stranger)->getJson("/api/v1/campaigns/{$campaign->id}/candidates")->assertNotFound();
        $this->postJson("/api/v1/campaigns/{$campaign->id}/candidates/{$candidate->id}/select")->assertNotFound();
        $this->as($candidate->user)->postJson("/api/v1/campaigns/{$campaign->id}/candidates/{$candidate->id}/select")->assertNotFound();

        $response = $this->as($this->dev)->getJson("/api/v1/campaigns/{$campaign->id}/candidates")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.capacity', 2);
        $this->assertStringNotContainsString($candidate->testing_email, $response->getContent());
        $this->assertSame('pending', $candidate->fresh()->status);
    }

    public function test_une_candidature_d_une_autre_campagne_ou_d_un_autre_membre_renvoie_404(): void
    {
        $mine = $this->campaign();
        $foreign = $this->candidate(Campaign::factory()->published()->create());

        // Candidat d'une autre campagne glissé sous ma campagne.
        $this->decide($mine, $foreign, 'select')->assertNotFound();
        // Retrait de la candidature d'un autre membre.
        $this->as(User::factory()->create())->postJson("/api/v1/me/candidacies/{$foreign->id}/withdraw")->assertNotFound();
        $this->assertSame('pending', $foreign->fresh()->status);
    }

    public function test_mes_candidatures_et_la_fiche_campagne_indiquent_mon_statut(): void
    {
        $campaign = $this->campaign();
        $member = User::factory()->create();
        $this->apply($campaign, $member)->assertCreated();
        $this->candidate($campaign);

        $this->getJson('/api/v1/me/candidacies')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.campaign.id', $campaign->id);
        $this->getJson("/api/v1/campaigns/{$campaign->id}")->assertOk()->assertJsonPath('data.my_candidacy.status', 'pending');
    }
}
