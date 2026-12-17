<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Catalog\Models\Category;
use App\Modules\Identity\Models\Role;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampaignManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $dev;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
        $this->dev = User::factory()->create();
    }

    private function app(array $platforms = ['android', 'web']): Application
    {
        return Application::factory()->platforms($platforms)->create(['owner_id' => $this->dev->id]);
    }

    private function payload(Application $app, array $overrides = []): array
    {
        return array_merge([
            'application_id' => $app->id,
            'title' => 'Bêta fermée',
            'short_description' => 'Testez la nouvelle version.',
            'capacity' => 12,
            'duration_days' => 14,
            'platforms' => [['platform' => 'android', 'options' => ['track' => 'closed']]],
            'target_countries' => ['CI', 'SN'],
            'reward_enabled' => false,
        ], $overrides);
    }

    public function test_un_membre_cree_une_application(): void
    {
        $this->actingAs($this->dev, 'web')->postJson('/api/v1/applications', [
            'name' => 'Budget Facile',
            'description' => 'Suivi de budget',
            'category_id' => Category::first()->id,
            'public_url' => 'https://example.com',
            'platforms' => ['android', 'ios'],
        ])->assertCreated()->assertJsonPath('data.platforms', ['android', 'ios']);
    }

    public function test_une_url_publique_dangereuse_est_refusee(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html,x', 'ftp://example.com'] as $url) {
            $this->actingAs($this->dev, 'web')->postJson('/api/v1/applications', [
                'name' => 'App', 'description' => 'x', 'category_id' => Category::first()->id,
                'public_url' => $url, 'platforms' => ['web'],
            ])->assertUnprocessable()->assertJsonValidationErrors('public_url');
        }
    }

    public function test_l_icone_est_reencodee_en_webp(): void
    {
        Storage::fake('public');
        $app = $this->app();

        $response = $this->actingAs($this->dev, 'web')->postJson("/api/v1/applications/{$app->id}/icon", [
            'icon' => UploadedFile::fake()->image('icon.png', 300, 200),
        ])->assertOk();

        $path = $app->fresh()->icon_path;
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString('.webp', $response->json('data.icon_url'));
    }

    public function test_un_fichier_qui_n_est_pas_une_image_est_refuse(): void
    {
        Storage::fake('public');
        $app = $this->app();

        $this->actingAs($this->dev, 'web')->postJson("/api/v1/applications/{$app->id}/icon", [
            'icon' => UploadedFile::fake()->create('icon.png', 10, 'application/x-php'),
        ])->assertUnprocessable()->assertJsonValidationErrors('icon');
    }

    public function test_creation_d_une_campagne_en_brouillon(): void
    {
        $app = $this->app();

        $this->actingAs($this->dev, 'web')->postJson('/api/v1/campaigns', $this->payload($app))
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.target_countries', ['CI', 'SN'])
            ->assertJsonPath('data.platform_details.0.options.track', 'closed');
    }

    public function test_la_plateforme_doit_etre_declaree_dans_l_application(): void
    {
        $app = $this->app(['android']);

        $this->actingAs($this->dev, 'web')
            ->postJson('/api/v1/campaigns', $this->payload($app, ['platforms' => [['platform' => 'ios', 'options' => ['invite_mode' => 'email']]]]))
            ->assertUnprocessable()->assertJsonValidationErrors('platforms.0.platform');
    }

    public function test_ios_exige_un_mode_d_invitation_testflight(): void
    {
        $app = $this->app(['ios']);

        $this->actingAs($this->dev, 'web')
            ->postJson('/api/v1/campaigns', $this->payload($app, ['platforms' => [['platform' => 'ios']]]))
            ->assertUnprocessable()->assertJsonValidationErrors('platforms.0.options.invite_mode');
    }

    public function test_la_recompense_exige_montant_devise_et_conditions(): void
    {
        $app = $this->app();

        $this->actingAs($this->dev, 'web')
            ->postJson('/api/v1/campaigns', $this->payload($app, ['reward_enabled' => true]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reward_amount', 'reward_currency', 'reward_conditions', 'reward_payment_method', 'reward_payment_delay_days']);

        $this->postJson('/api/v1/campaigns', $this->payload($app, [
            'reward_enabled' => true, 'reward_amount' => '2000', 'reward_currency' => 'XOF',
            'reward_conditions' => '14 jours de test et un rapport', 'reward_payment_method' => 'Mobile Money', 'reward_payment_delay_days' => 7,
        ]))->assertCreated()->assertJsonPath('data.reward.amount', '2000.00')->assertJsonPath('data.reward.currency', 'XOF');

        $this->postJson('/api/v1/campaigns', $this->payload($app, ['reward_enabled' => true, 'reward_currency' => 'BTC']))
            ->assertJsonValidationErrors('reward_currency');
    }

    public function test_les_identifiants_de_demo_web_sont_chiffres_et_jamais_publics(): void
    {
        $app = $this->app(['web']);
        $id = $this->actingAs($this->dev, 'web')->postJson('/api/v1/campaigns', $this->payload($app, [
            'platforms' => [['platform' => 'web', 'options' => ['browsers' => ['chrome']], 'demo_credentials' => 'demo / secret123']],
        ]))->assertCreated()->assertJsonPath('data.owner.demo_credentials.web', 'demo / secret123')->json('data.id');

        $raw = DB::table('campaign_platforms')->where('campaign_id', $id)->value('demo_credentials');
        $this->assertStringNotContainsString('secret123', $raw, 'Chiffré en base');

        Campaign::find($id)->forceFill(['status' => 'published', 'published_at' => now()])->save();
        $this->asVisitor();
        $public = $this->getJson("/api/v1/campaigns/{$id}")->assertOk();
        $this->assertStringNotContainsString('secret123', $public->getContent());
        $public->assertJsonMissingPath('data.owner');
    }

    public function test_un_membre_ne_peut_pas_creer_une_campagne_sur_l_application_d_un_autre(): void
    {
        $other = Application::factory()->create();

        $this->actingAs($this->dev, 'web')->postJson('/api/v1/campaigns', $this->payload($other))->assertNotFound();
        $this->assertDatabaseCount('campaigns', 0);
    }

    /** IDOR (§21) : modifier, publier ou voir le brouillon d'un autre donne 404. */
    public function test_un_membre_ne_peut_pas_toucher_aux_campagnes_d_un_autre(): void
    {
        $campaign = Campaign::factory()->create(['title' => 'Original']);
        $this->actingAs($this->dev, 'web');

        $this->getJson("/api/v1/campaigns/{$campaign->id}")->assertNotFound();
        $this->putJson("/api/v1/campaigns/{$campaign->id}", ['title' => 'Piraté'])->assertNotFound();
        $this->postJson("/api/v1/campaigns/{$campaign->id}/publish", ['compliance_accepted' => true])->assertNotFound();
        $this->postJson("/api/v1/campaigns/{$campaign->id}/archive")->assertNotFound();
        $this->putJson("/api/v1/applications/{$campaign->application_id}", ['name' => 'x'])->assertNotFound();

        $this->assertSame('Original', $campaign->fresh()->title);
        $this->assertSame('draft', $campaign->fresh()->status);
    }

    public function test_modifier_une_campagne_publiee_la_renvoie_en_moderation(): void
    {
        $app = $this->app();
        $campaign = Campaign::factory()->published()->for($app)->create();
        $payload = collect($this->payload($app, ['title' => 'Bêta corrigée']))->except('application_id')->all();

        $this->getJson('/api/v1/campaigns')->assertJsonCount(1, 'data');

        $this->actingAs($this->dev, 'web')->putJson("/api/v1/campaigns/{$campaign->id}", $payload)
            ->assertOk()->assertJsonPath('data.status', 'pending_moderation')->assertJsonPath('data.title', 'Bêta corrigée');

        $this->assertDatabaseHas('status_histories', ['entity_type' => 'campaign', 'entity_id' => $campaign->id, 'from_status' => 'published', 'to_status' => 'pending_moderation', 'reason' => 'edited']);
        // Retirée du catalogue pendant la relecture.
        $this->asVisitor()->getJson('/api/v1/campaigns')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/campaigns/{$campaign->id}")->assertNotFound();
    }

    public function test_une_campagne_en_cours_ou_terminee_n_est_pas_modifiable(): void
    {
        $app = $this->app();
        $payload = collect($this->payload($app))->except('application_id')->all();

        foreach (['in_progress', 'completed', 'suspended', 'pending_moderation'] as $status) {
            $campaign = Campaign::factory()->status($status)->for($app)->create();
            $this->actingAs($this->dev, 'web')->putJson("/api/v1/campaigns/{$campaign->id}", $payload)
                ->assertUnprocessable()->assertJsonValidationErrors('campaign');
        }
    }

    public function test_la_capacite_ne_descend_pas_sous_les_selectionnes(): void
    {
        $app = $this->app();
        $campaign = Campaign::factory()->published()->for($app)->create(['capacity' => 3]);
        CampaignCandidate::factory()->status('selected')->create(['campaign_id' => $campaign->id]);
        CampaignCandidate::factory()->status('selected')->create(['campaign_id' => $campaign->id]);

        $this->actingAs($this->dev, 'web')->putJson("/api/v1/campaigns/{$campaign->id}", collect($this->payload($app, ['capacity' => 1]))->except('application_id')->all())
            ->assertUnprocessable()->assertJsonValidationErrors('capacity');
        $this->assertSame('published', $campaign->fresh()->status);
    }

    public function test_une_campagne_complete_modifiee_redevient_complete_une_fois_approuvee(): void
    {
        $app = $this->app();
        $campaign = Campaign::factory()->status('recruitment_full')->for($app)->create(['capacity' => 1]);
        CampaignCandidate::factory()->status('selected')->create(['campaign_id' => $campaign->id]);
        $moderator = User::factory()->create();
        $this->seed(RolesAndPermissionsSeeder::class);
        $moderator->roles()->attach(Role::query()->where('name', Role::MODERATOR)->firstOrFail());

        $this->actingAs($this->dev, 'web')->putJson("/api/v1/campaigns/{$campaign->id}", collect($this->payload($app, ['capacity' => 1]))->except('application_id')->all())
            ->assertOk()->assertJsonPath('data.status', 'pending_moderation');

        $this->asVisitor()->actingAs($moderator, 'web')->postJson("/api/v1/moderation/campaigns/{$campaign->id}/approve")->assertOk();
        $this->assertSame('recruitment_full', $campaign->fresh()->status);
    }

    public function test_publier_envoie_en_moderation_et_exige_la_conformite(): void
    {
        $campaign = Campaign::factory()->for($this->app())->create();
        $this->actingAs($this->dev, 'web');

        $this->postJson("/api/v1/campaigns/{$campaign->id}/publish")->assertUnprocessable()->assertJsonValidationErrors('compliance_accepted');

        $this->postJson("/api/v1/campaigns/{$campaign->id}/publish", ['compliance_accepted' => true])
            ->assertOk()->assertJsonPath('data.status', 'pending_moderation');

        $this->assertNotNull($campaign->fresh()->compliance_accepted_at);
        $this->assertDatabaseHas('status_histories', ['entity_type' => 'campaign', 'entity_id' => $campaign->id, 'from_status' => 'draft', 'to_status' => 'pending_moderation', 'actor_id' => $this->dev->id]);
        // Pas encore visible du public
        $this->asVisitor();
        $this->getJson("/api/v1/campaigns/{$campaign->id}")->assertNotFound();
    }

    public function test_publier_exige_une_adresse_email_verifiee(): void
    {
        $this->dev->forceFill(['email_verified_at' => null])->save();
        $campaign = Campaign::factory()->for($this->app())->create();

        $this->actingAs($this->dev, 'web')->postJson("/api/v1/campaigns/{$campaign->id}/publish", ['compliance_accepted' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('campaign');
    }

    public function test_l_offre_gratuite_limite_a_2_campagnes_actives_quand_le_paiement_est_active(): void
    {
        config(['billing.enabled' => true]);
        $app = $this->app();
        Campaign::factory()->for($app)->status('published')->create();
        Campaign::factory()->for($app)->status('pending_moderation')->create();
        Campaign::factory()->for($app)->status('completed')->create(); // ne compte pas
        $third = Campaign::factory()->for($app)->create();

        $this->actingAs($this->dev, 'web')->postJson("/api/v1/campaigns/{$third->id}/publish", ['compliance_accepted' => true])
            ->assertUnprocessable()
            ->assertJsonPath('errors.campaign.0', 'Votre offre permet 2 campagnes actives à la fois. Passez en Premium pour en ouvrir davantage.');
        $this->assertSame('draft', $third->fresh()->status);
    }

    public function test_tout_est_gratuit_quand_le_paiement_est_desactive(): void
    {
        // Décision du 17/12/2026 : pas de paiement pour le moment, chacun a le quota de l'offre la plus haute (10).
        $app = $this->app();
        Campaign::factory()->for($app)->count(9)->status('published')->create();
        $tenth = Campaign::factory()->for($app)->create();
        $eleventh = Campaign::factory()->for($app)->create();

        $this->actingAs($this->dev, 'web')->postJson("/api/v1/campaigns/{$tenth->id}/publish", ['compliance_accepted' => true])
            ->assertOk();
        $this->postJson("/api/v1/campaigns/{$eleventh->id}/publish", ['compliance_accepted' => true])
            ->assertUnprocessable()
            ->assertJsonPath('errors.campaign.0', 'Vous pouvez avoir au plus 10 campagnes actives à la fois.');
    }

    public function test_cycle_de_vie_par_le_proprietaire(): void
    {
        $campaign = Campaign::factory()->for($this->app())->published()->create();
        $this->actingAs($this->dev, 'web');

        $this->postJson("/api/v1/campaigns/{$campaign->id}/archive")->assertUnprocessable(); // pas depuis « publiée »
        $this->postJson("/api/v1/campaigns/{$campaign->id}/close")->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->postJson("/api/v1/campaigns/{$campaign->id}/complete")->assertOk()->assertJsonPath('data.status', 'completed');
        $this->postJson("/api/v1/campaigns/{$campaign->id}/archive")->assertOk()->assertJsonPath('data.status', 'archived');
        $this->assertSame(3, DB::table('status_histories')->where('entity_id', $campaign->id)->count());
    }

    public function test_le_proprietaire_ne_peut_pas_lever_une_suspension(): void
    {
        $campaign = Campaign::factory()->for($this->app())->status('suspended')->create();

        $this->actingAs($this->dev, 'web')->postJson("/api/v1/campaigns/{$campaign->id}/close")->assertUnprocessable();
        $this->assertSame('suspended', $campaign->fresh()->status);
    }

    public function test_une_application_avec_campagne_publiee_ne_peut_pas_etre_supprimee(): void
    {
        $app = $this->app();
        Campaign::factory()->for($app)->published()->create();

        $this->actingAs($this->dev, 'web')->deleteJson("/api/v1/applications/{$app->id}")->assertUnprocessable();
        $this->assertDatabaseHas('applications', ['id' => $app->id]);
    }
}
