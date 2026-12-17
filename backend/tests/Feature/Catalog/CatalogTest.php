<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Catalog\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CategorySeeder::class);
    }

    private function campaignIds(string $query = ''): array
    {
        return collect($this->getJson('/api/v1/campaigns'.$query)->assertOk()->json('data'))->pluck('id')->all();
    }

    public function test_un_visiteur_voit_uniquement_les_campagnes_publiques(): void
    {
        $visible = collect(['published', 'recruitment_full', 'in_progress', 'completed'])
            ->map(fn ($s) => Campaign::factory()->status($s)->create()->id);
        foreach (['draft', 'pending_moderation', 'suspended', 'archived'] as $s) {
            Campaign::factory()->status($s)->create();
        }

        $this->assertEqualsCanonicalizing($visible->all(), $this->campaignIds());
    }

    public function test_la_pagination_est_faite_par_le_serveur_par_12_et_garde_les_filtres(): void
    {
        Campaign::factory()->count(15)->published()->create(['reward_enabled' => true, 'reward_amount' => 5, 'reward_currency' => 'EUR']);

        $page1 = $this->getJson('/api/v1/campaigns?reward=with')->assertOk();
        $page1->assertJsonCount(12, 'data')->assertJsonPath('meta.total', 15)->assertJsonPath('meta.last_page', 2);
        $this->assertStringContainsString('reward=with', $page1->json('links.next'));

        $this->getJson('/api/v1/campaigns?reward=with&page=2')->assertJsonCount(3, 'data');
    }

    public function test_recherche_par_nom_d_application_et_par_mot_cle(): void
    {
        $app = Application::factory()->create(['name' => 'Budget Facile']);
        $a = Campaign::factory()->published()->for($app)->create(['title' => 'Version 2']);
        $b = Campaign::factory()->published()->create(['title' => 'Jeu de cartes', 'short_description' => 'Mode multijoueur']);

        $this->assertSame([$a->id], $this->campaignIds('?q=budget'));
        $this->assertSame([$b->id], $this->campaignIds('?q=multijoueur'));
        $this->assertSame([], $this->campaignIds('?q='.urlencode('100%')));
    }

    public function test_filtres_plateforme_categorie_recompense(): void
    {
        $games = Category::where('slug', 'games')->first();
        $android = Campaign::factory()->published()->onPlatforms(['android'])->create();
        $ios = Campaign::factory()->published()->onPlatforms(['ios'])
            ->for(Application::factory()->state(['category_id' => $games->id]))
            ->create(['reward_enabled' => true, 'reward_amount' => 10, 'reward_currency' => 'USD']);

        $this->assertSame([$ios->id], $this->campaignIds('?platform=ios'));
        $this->assertSame([$ios->id], $this->campaignIds('?category=games'));
        $this->assertSame([$ios->id], $this->campaignIds('?reward=with'));
        $this->assertSame([$android->id], $this->campaignIds('?reward=without'));
    }

    public function test_filtre_pays_inclut_les_campagnes_ouvertes_a_tous(): void
    {
        $all = Campaign::factory()->published()->create();
        $ci = Campaign::factory()->published()->create();
        $ci->syncCountries(['CI', 'SN']);
        $fr = Campaign::factory()->published()->create();
        $fr->syncCountries(['FR']);

        $this->assertEqualsCanonicalizing([$all->id, $ci->id], $this->campaignIds('?country=CI'));
    }

    public function test_filtre_campagnes_ouvertes(): void
    {
        $open = Campaign::factory()->published()->create();
        $fullWithWaitlist = Campaign::factory()->status('recruitment_full')->create(['waitlist_enabled' => true]);
        Campaign::factory()->status('recruitment_full')->create(['waitlist_enabled' => false]);
        Campaign::factory()->status('in_progress')->create();
        Campaign::factory()->published()->create(['apply_deadline' => now()->subDay()]);

        $this->assertEqualsCanonicalizing([$open->id, $fullWithWaitlist->id], $this->campaignIds('?open=1'));
    }

    public function test_les_indicateurs_restent_distincts(): void
    {
        Campaign::factory()->published()->create([
            'applications_count' => 20, 'selected_count' => 12, 'console_added_count' => 10, 'started_count' => 8,
        ]);

        $this->getJson('/api/v1/campaigns')
            ->assertJsonPath('data.0.stats', ['selected' => 12, 'console_added' => 10, 'started' => 8]);
    }

    public function test_un_parametre_invalide_est_refuse(): void
    {
        $this->getJson('/api/v1/campaigns?platform=windows')->assertUnprocessable();
        $this->getJson('/api/v1/campaigns?country=XX')->assertUnprocessable();
    }

    public function test_le_catalogue_fait_un_nombre_de_requetes_constant(): void
    {
        Campaign::factory()->count(3)->published()->create();
        DB::enableQueryLog();
        $this->getJson('/api/v1/campaigns')->assertOk();
        $few = count(DB::getQueryLog());

        Campaign::factory()->count(9)->published()->create();
        DB::flushQueryLog();
        $this->getJson('/api/v1/campaigns')->assertOk();

        $this->assertSame($few, count(DB::getQueryLog()), 'Pas de requête par campagne (N+1)');
    }
}
