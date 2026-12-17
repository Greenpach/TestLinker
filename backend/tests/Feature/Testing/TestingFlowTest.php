<?php

namespace Tests\Feature\Testing;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Recruitment\Models\CampaignCandidate;
use App\Modules\Testing\Notifications\DeveloperUpdate;
use App\Modules\Testing\Notifications\TesterUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Lot 4 : e-mail de test journalisé, ajout dans la console, lien de test, participation, rapports,
 * validation ou contestation, et les indicateurs séparés (§5, §6.4, §6.5, Q4).
 */
class TestingFlowTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://play.google.com/apps/testing/com.exemple.app';

    private User $dev;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->dev = User::factory()->create();
    }

    private function as(User $user): static
    {
        return $this->asVisitor()->actingAs($user, 'web');
    }

    private function campaign(string $status = 'published', array $attributes = []): Campaign
    {
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);

        return Campaign::factory()->status($status)->create(['application_id' => $app->id, 'capacity' => 3, ...$attributes]);
    }

    private function candidate(Campaign $campaign, string $status = 'selected'): CampaignCandidate
    {
        return CampaignCandidate::factory()->status($status)->create(['campaign_id' => $campaign->id, 'testing_email' => 'testeur@example.com']);
    }

    private function owner(Campaign $campaign, CampaignCandidate $candidate, string $method, string $path, array $data = [], ?User $as = null): TestResponse
    {
        return $this->as($as ?? $this->dev)->json($method, "/api/v1/campaigns/{$campaign->id}/candidates/{$candidate->id}/$path", $data);
    }

    private function tester(CampaignCandidate $candidate, string $method, string $path, array $data = [], ?User $as = null): TestResponse
    {
        return $this->as($as ?? $candidate->user)->json($method, "/api/v1/me/candidacies/{$candidate->id}/$path", $data);
    }

    /** Candidat sélectionné → ajouté dans la console → lien envoyé, par l'API. */
    private function linkSent(Campaign $campaign): CampaignCandidate
    {
        $candidate = $this->candidate($campaign);
        $this->owner($campaign, $candidate, 'POST', 'console-added')->assertOk();
        $this->owner($campaign, $candidate, 'POST', 'test-link', ['test_url' => self::URL, 'instructions' => 'Rejoignez le groupe puis installez.'])->assertOk();

        return $candidate->fresh();
    }

    // --- E-mail de test ---------------------------------------------------

    public function test_le_developpeur_voit_l_email_de_test_d_un_selectionne_et_l_acces_est_journalise(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->candidate($campaign);

        $this->owner($campaign, $candidate, 'GET', 'testing-email')
            ->assertOk()->assertJsonPath('data.testing_email', 'testeur@example.com')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertDatabaseHas('sensitive_accesses', [
            'actor_id' => $this->dev->id, 'action' => 'testing_email.view',
            'subject_type' => 'campaign_candidate', 'subject_id' => $candidate->id,
        ]);
    }

    public function test_l_email_de_test_reste_cache_avant_la_selection_et_pour_les_autres(): void
    {
        $campaign = $this->campaign();
        $pending = $this->candidate($campaign, 'pending');
        $selected = $this->candidate($campaign);

        $this->owner($campaign, $pending, 'GET', 'testing-email')->assertUnprocessable();
        // Un autre membre, ou le candidat lui-même par cette route : 404 (IDOR).
        $this->owner($campaign, $selected, 'GET', 'testing-email', as: User::factory()->create())->assertNotFound();
        $this->owner($campaign, $selected, 'GET', 'testing-email', as: $selected->user)->assertNotFound();
        // La liste des candidats ne contient jamais l'adresse.
        $this->as($this->dev)->getJson("/api/v1/campaigns/{$campaign->id}/candidates")->assertOk()->assertJsonMissingPath('data.0.testing_email');
        $this->assertDatabaseCount('sensitive_accesses', 0);
    }

    // --- Console et lien --------------------------------------------------

    public function test_ajout_dans_la_console_puis_envoi_du_lien(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->candidate($campaign);

        // Le lien ne peut pas partir avant l'ajout déclaré dans la console.
        $this->owner($campaign, $candidate, 'POST', 'test-link', ['test_url' => self::URL])->assertUnprocessable();

        $this->owner($campaign, $candidate, 'POST', 'console-added')->assertOk()
            ->assertJsonPath('data.status', 'console_added');
        $this->assertNotNull($candidate->fresh()->console_added_at);
        $this->assertSame(1, $campaign->fresh()->console_added_count);

        $this->owner($campaign, $candidate, 'POST', 'test-link', ['test_url' => self::URL, 'instructions' => 'Code : 1234'])->assertOk()
            ->assertJsonPath('data.status', 'link_sent')
            ->assertJsonPath('data.participation.status', 'not_started')
            ->assertJsonPath('data.link.viewed_at', null)
            ->assertJsonMissingPath('data.link.test_url');

        $raw = DB::table('test_invitations')->first();
        $this->assertStringNotContainsString('play.google.com', $raw->test_url, 'Le lien doit être chiffré en base.');
        $this->assertStringNotContainsString('1234', (string) $raw->instructions);
        $fresh = $campaign->fresh();
        $this->assertSame([1, 1, 1], [$fresh->selected_count, $fresh->console_added_count, $fresh->link_sent_count]);

        // L'e-mail ne contient pas le lien : il renvoie vers l'espace sécurisé.
        Notification::assertSentTo($candidate->user, TesterUpdate::class, function (TesterUpdate $n) use ($candidate) {
            if ($n->event !== 'link_sent') {
                return false;
            }
            $mail = json_encode($n->toMail($candidate->user)->toArray(), JSON_UNESCAPED_SLASHES);
            $this->assertStringNotContainsString('play.google.com', $mail);
            $this->assertStringContainsString("/candidacies/{$candidate->id}/test", $mail);

            return true;
        });
    }

    public function test_seuls_les_liens_https_sont_acceptes(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->candidate($campaign, 'console_added');

        foreach (['http://exemple.com/test', 'javascript:alert(1)', 'data:text/html,<b>x</b>', 'https://user:pass@exemple.com', 'https://exemple.com/a b', '//exemple.com', 'https://'.str_repeat('a', 2050).'.com'] as $url) {
            $this->owner($campaign, $candidate, 'POST', 'test-link', ['test_url' => $url])
                ->assertUnprocessable()->assertJsonValidationErrors('test_url');
        }
        $this->assertDatabaseCount('test_invitations', 0);
    }

    public function test_renvoyer_le_lien_conserve_l_historique(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);

        $this->owner($campaign, $candidate, 'POST', 'test-link', ['test_url' => 'https://testflight.apple.com/join/ABCD'])->assertOk();

        $this->owner($campaign, $candidate, 'GET', 'test-links')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.test_url', 'https://testflight.apple.com/join/ABCD')
            ->assertJsonPath('data.0.superseded_at', null)
            ->assertJsonPath('data.1.test_url', self::URL);
        $this->assertNotNull(DB::table('test_invitations')->where('id', 1)->value('superseded_at'));
        $this->assertSame(1, $campaign->fresh()->link_sent_count);
        Notification::assertSentTo($candidate->user, TesterUpdate::class, fn ($n) => $n->event === 'link_resent');

        // Le testeur voit le nouveau lien.
        $this->tester($candidate, 'GET', 'test-link')->assertOk()->assertJsonPath('data.test_url', 'https://testflight.apple.com/join/ABCD');
    }

    public function test_un_autre_membre_ne_touche_pas_au_lien(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);
        $intruder = User::factory()->create();

        $this->owner($campaign, $candidate, 'POST', 'console-added', as: $intruder)->assertNotFound();
        $this->owner($campaign, $candidate, 'GET', 'test-links', as: $intruder)->assertNotFound();
        $this->owner($campaign, $candidate, 'POST', 'test-link', ['test_url' => self::URL], as: $intruder)->assertNotFound();
        $this->tester($candidate, 'GET', 'test-link', as: $intruder)->assertNotFound();

        // Un candidat d'une autre campagne du même développeur : 404 (liaison de routes limitée).
        $other = $this->campaign();
        $this->owner($other, $candidate, 'GET', 'test-links')->assertNotFound();
    }

    // --- Espace testeur ---------------------------------------------------

    public function test_le_testeur_ouvre_son_lien_et_la_consultation_est_enregistree(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->candidate($campaign);

        $this->tester($candidate, 'GET', 'test-link')->assertNotFound();

        $candidate = $this->linkSent($campaign);
        $this->tester($candidate, 'GET', 'test-link')->assertOk()
            ->assertJsonPath('data.test_url', self::URL)
            ->assertJsonPath('data.instructions', 'Rejoignez le groupe puis installez.');

        $viewed = DB::table('test_invitations')->value('viewed_at');
        $this->assertNotNull($viewed);
        $this->owner($campaign, $candidate, 'GET', 'test-links')->assertJsonPath('data.0.viewed_at', fn ($v) => $v !== null);

        // Mes candidatures indiquent qu'un lien attend, sans l'afficher.
        $this->as($candidate->user)->getJson('/api/v1/me/candidacies')->assertOk()
            ->assertJsonPath('data.0.has_test_link', true)
            ->assertJsonMissingPath('data.0.test_url');
    }

    public function test_parcours_complet_du_testeur_et_indicateurs_separes(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);

        // La fin ne peut pas être déclarée avant le début.
        $this->tester($candidate, 'POST', 'participation/complete')->assertUnprocessable();

        $this->tester($candidate, 'POST', 'participation/start')->assertOk()->assertJsonPath('data.participation.status', 'started');
        $this->assertSame(1, $campaign->fresh()->started_count);
        $this->assertSame(0, $campaign->fresh()->completed_count);
        Notification::assertSentTo($this->dev, DeveloperUpdate::class, fn ($n) => $n->event === 'started');

        $this->tester($candidate, 'POST', 'reports', ['type' => 'bug', 'description' => 'Plantage au lancement', 'steps' => '1. Ouvrir', 'expected' => 'Accueil', 'actual' => 'Écran noir'])
            ->assertCreated()->assertJsonPath('data.type', 'bug');
        $this->assertSame('feedback_submitted', $candidate->participation()->first()->status);
        Notification::assertSentTo($this->dev, DeveloperUpdate::class, fn ($n) => $n->event === 'report_submitted');

        $this->tester($candidate, 'POST', 'participation/complete')->assertOk()->assertJsonPath('data.participation.status', 'completed');
        $fresh = $campaign->fresh();
        $this->assertSame(
            ['applications' => 1, 'selected' => 1, 'console_added' => 1, 'link_sent' => 1, 'started' => 1, 'completed' => 1, 'waitlisted' => 0],
            ['applications' => $fresh->applications_count, 'selected' => $fresh->selected_count, 'console_added' => $fresh->console_added_count,
                'link_sent' => $fresh->link_sent_count, 'started' => $fresh->started_count, 'completed' => $fresh->completed_count, 'waitlisted' => $fresh->waitlisted_count],
        );

        // Le développeur valide ; le testeur est prévenu.
        $this->owner($campaign, $candidate, 'POST', 'participation/validate')->assertOk()->assertJsonPath('data.participation.status', 'validated');
        Notification::assertSentTo($candidate->user, TesterUpdate::class, fn ($n) => $n->event === 'validated');
        $this->assertDatabaseHas('status_histories', ['entity_type' => 'test_participation', 'to_status' => 'validated', 'actor_id' => $this->dev->id]);
    }

    public function test_contester_exige_un_motif_et_seul_le_developpeur_decide(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);
        $this->tester($candidate, 'POST', 'participation/start')->assertOk();

        // Pas de validation avant la fin déclarée.
        $this->owner($campaign, $candidate, 'POST', 'participation/validate')->assertUnprocessable();
        $this->tester($candidate, 'POST', 'participation/complete')->assertOk();

        // Le testeur ne peut pas valider sa propre participation.
        $this->owner($campaign, $candidate, 'POST', 'participation/validate', as: $candidate->user)->assertNotFound();

        $this->owner($campaign, $candidate, 'POST', 'participation/contest')->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->owner($campaign, $candidate, 'POST', 'participation/contest', ['reason' => 'Aucune activité visible'])->assertOk()
            ->assertJsonPath('data.participation.status', 'disputed')
            ->assertJsonPath('data.participation.reason', 'Aucune activité visible');
        Notification::assertSentTo($candidate->user, TesterUpdate::class, fn ($n) => $n->event === 'contested' && $n->reason === 'Aucune activité visible');
    }

    public function test_rapports_reponse_du_developpeur_et_cloisonnement(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);

        // Pas de rapport avant le début déclaré.
        $this->tester($candidate, 'POST', 'reports', ['type' => 'suggestion', 'description' => 'Mode sombre'])->assertUnprocessable();
        $this->tester($candidate, 'POST', 'participation/start')->assertOk();
        $this->tester($candidate, 'POST', 'reports', ['type' => 'inconnu', 'description' => ''])->assertUnprocessable()->assertJsonValidationErrors(['type', 'description']);
        $report = $this->tester($candidate, 'POST', 'reports', ['type' => 'suggestion', 'description' => 'Mode sombre'])->assertCreated()->json('data.id');

        // Un autre membre : 404 avant même la validation des champs.
        $this->tester($candidate, 'POST', 'reports', ['type' => 'x'], as: User::factory()->create())->assertNotFound();
        $this->tester($candidate, 'GET', 'reports', as: User::factory()->create())->assertNotFound();

        $this->owner($campaign, $candidate, 'GET', 'reports')->assertOk()->assertJsonCount(1, 'data');
        $this->owner($campaign, $candidate, 'POST', "reports/{$report}/reply", ['reply' => 'Prévu pour la 2.1'])->assertOk()
            ->assertJsonPath('data.developer_reply', 'Prévu pour la 2.1')
            ->assertJsonPath('data.handled_at', fn ($v) => $v !== null);
        $this->tester($candidate, 'GET', 'reports')->assertJsonPath('data.0.developer_reply', 'Prévu pour la 2.1');

        // Le rapport d'un autre testeur ne peut pas être atteint par cette candidature.
        $other = $this->linkSent($campaign);
        $this->owner($campaign, $other, 'POST', "reports/{$report}/reply", ['reply' => 'x'])->assertNotFound();
    }

    // --- Retrait, annulation, campagne ---------------------------------------

    public function test_un_retrait_apres_l_envoi_du_lien_abandonne_la_participation(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);
        $this->tester($candidate, 'POST', 'participation/start')->assertOk();

        $this->as($candidate->user)->postJson("/api/v1/me/candidacies/{$candidate->id}/withdraw")->assertOk();

        $this->assertSame('abandoned', $candidate->participation()->first()->status);
        $fresh = $campaign->fresh();
        $this->assertSame([0, 0, 0], [$fresh->selected_count, $fresh->link_sent_count, $fresh->started_count]);
        // Le lien n'est plus accessible.
        $this->tester($candidate, 'GET', 'test-link')->assertNotFound();
    }

    public function test_apres_la_fin_declaree_ni_retrait_ni_annulation(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);
        $this->tester($candidate, 'POST', 'participation/start')->assertOk();
        $this->tester($candidate, 'POST', 'participation/complete')->assertOk();

        $this->as($candidate->user)->postJson("/api/v1/me/candidacies/{$candidate->id}/withdraw")->assertUnprocessable();
        $this->owner($campaign, $candidate, 'POST', 'deselect', ['reason' => 'x'])->assertUnprocessable();
        $this->assertSame('link_sent', $candidate->fresh()->status);
    }

    public function test_un_testeur_de_nouveau_selectionne_repart_de_zero(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);
        $this->tester($candidate, 'POST', 'participation/start')->assertOk();

        $this->owner($campaign, $candidate, 'POST', 'deselect', ['reason' => 'Erreur de ma part'])->assertOk();
        $this->assertSame('abandoned', $candidate->participation()->first()->status);

        $this->owner($campaign, $candidate, 'POST', 'restore', ['reason' => 'Je reviens sur ma décision'])->assertOk();
        $this->owner($campaign, $candidate, 'POST', 'select')->assertOk();
        $this->owner($campaign, $candidate, 'POST', 'console-added')->assertOk();
        $this->owner($campaign, $candidate, 'POST', 'test-link', ['test_url' => self::URL])->assertOk()
            ->assertJsonPath('data.participation.status', 'not_started')
            ->assertJsonPath('data.participation.started_at', null);
    }

    public function test_les_tests_continuent_pendant_la_relecture_d_une_modification(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);
        $campaign->forceFill(['status' => 'pending_moderation'])->save();

        $this->tester($candidate, 'GET', 'test-link')->assertOk();
        $this->tester($candidate, 'POST', 'participation/start')->assertOk();

        // Une campagne suspendue gèle les tests.
        $campaign->forceFill(['status' => 'suspended'])->save();
        $this->tester($candidate, 'POST', 'participation/complete')->assertUnprocessable()->assertJsonValidationErrors('campaign');
        $this->tester($candidate, 'GET', 'test-link')->assertNotFound();
    }

    public function test_la_validation_reste_possible_une_fois_la_campagne_terminee(): void
    {
        $campaign = $this->campaign();
        $candidate = $this->linkSent($campaign);
        $this->tester($candidate, 'POST', 'participation/start')->assertOk();
        $this->tester($candidate, 'POST', 'participation/complete')->assertOk();
        $campaign->forceFill(['status' => 'completed'])->save();

        $this->owner($campaign, $candidate, 'POST', 'participation/validate')->assertOk();
    }
}
