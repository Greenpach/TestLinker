<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Identity\Models\Device;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Database\Factories\UserFactory;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Lot 8 : tests de sécurité transverses (§21 du cahier des charges, tests 23.6).
 * IDOR sur toutes les routes à identifiant, accès des visiteurs, CSRF, limitation des tentatives,
 * XSS, injection SQL, affectation de masse, chiffrement en base et en-têtes de sécurité.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    /** Routes ouvertes aux visiteurs (catalogue, profils publics, authentification, paiement désactivé). */
    private const PUBLIC_ROUTES = [
        'POST api/v1/auth/register', 'POST api/v1/auth/login', 'POST api/v1/auth/forgot-password',
        'POST api/v1/auth/reset-password', 'GET api/v1/plans', 'GET api/v1/billing/webhooks/{provider}',
        'GET api/v1/profiles/{username}', 'GET api/v1/categories', 'GET api/v1/campaigns',
        'GET api/v1/campaigns/{campaign}', 'GET api/v1/applications/{application}',
        'GET api/v1/legal/{page}',
    ];

    private User $dev;

    private User $tester;

    private User $stranger;

    /** @var array<string, int> */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->dev = User::factory()->create();
        $this->tester = User::factory()->create();
        $this->stranger = User::factory()->create();
    }

    /** Une campagne du développeur avec un testeur en cours de test, un rapport, une conversation et un litige. */
    private function fixtures(): void
    {
        $device = Device::factory()->create(['user_id' => $this->dev->id]);
        $application = Application::factory()->create(['owner_id' => $this->dev->id]);
        $campaign = Campaign::factory()->status('in_progress')->create(['application_id' => $application->id, 'capacity' => 3]);
        $candidate = CampaignCandidate::factory()->status('link_sent')->create([
            'campaign_id' => $campaign->id, 'user_id' => $this->tester->id, 'testing_email' => 'secret@example.com',
        ]);
        $participation = DB::table('test_participations')->insertGetId([
            'campaign_candidate_id' => $candidate->id, 'status' => 'started', 'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $report = DB::table('test_reports')->insertGetId([
            'participation_id' => $participation, 'type' => 'bug', 'description' => 'Plantage', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $conversation = DB::table('conversations')->insertGetId(['campaign_candidate_id' => $candidate->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('conversation_user')->insert([['conversation_id' => $conversation, 'user_id' => $this->dev->id], ['conversation_id' => $conversation, 'user_id' => $this->tester->id]]);
        $dispute = DB::table('disputes')->insertGetId([
            'disputable_type' => 'test_participation', 'disputable_id' => $participation, 'opened_by' => $this->dev->id,
            'respondent_id' => $this->tester->id, 'reason' => 'Test non fait', 'status' => 'open', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->ids = [
            'device' => $device->id, 'application' => $application->id, 'campaign' => $campaign->id,
            'candidate' => $candidate->id, 'candidacy' => $candidate->id, 'report' => $report,
            'conversation' => $conversation, 'dispute' => $dispute,
        ];
    }

    /** @return list<Route> */
    private function apiRoutes(): array
    {
        return array_values(array_filter(
            RouteFacade::getRoutes()->getRoutes(),
            fn (Route $route) => str_starts_with($route->uri(), 'api/v1/'),
        ));
    }

    private function key(Route $route): string
    {
        return $this->method($route).' '.$route->uri();
    }

    private function method(Route $route): string
    {
        return collect($route->methods())->first(fn ($m) => $m !== 'HEAD');
    }

    private function hit(Route $route): TestResponse
    {
        $uri = preg_replace_callback('/\{([a-z_]+)\}/', fn ($m) => match ($m[1]) {
            'username' => 'inconnu',
            'reference' => 'ABCDEFGHIJ',
            'id' => '9b2c7a4e-1f0d-4b8e-9a51-3c6d2e8f7a10',
            'role' => 'moderator',
            'provider' => 'fake',
            'hash' => sha1('x'),
            'key' => str_repeat('a', 32),
            default => (string) ($this->ids[$m[1]] ?? 1),
        }, $route->uri());

        return $this->json($this->method($route), '/'.$uri);
    }

    // --- Accès ------------------------------------------------------------

    public function test_toutes_les_routes_privees_refusent_les_visiteurs(): void
    {
        $this->fixtures();
        $routes = array_filter($this->apiRoutes(), fn (Route $r) => ! in_array($this->key($r), self::PUBLIC_ROUTES, true)
            && ! str_contains($r->uri(), 'billing/webhooks'));
        $this->assertGreaterThan(80, count($routes));

        foreach ($routes as $route) {
            $status = $this->asVisitor()->hit($route)->status();
            // 404 : route de paiement désactivée (tout est gratuit pour le moment).
            $this->assertContains($status, [401, 404], $this->key($route)." répond $status à un visiteur");
            if ($status === 404) {
                $this->assertContains('billing', $route->gatherMiddleware(), $this->key($route).' : 404 inattendu');
            }
        }
    }

    public function test_un_membre_ne_peut_agir_sur_aucune_ressource_d_un_autre_membre(): void
    {
        $this->fixtures();
        $params = ['application', 'campaign', 'candidate', 'candidacy', 'device', 'conversation', 'dispute'];
        $routes = array_filter($this->apiRoutes(), function (Route $r) use ($params) {
            return ! in_array($this->key($r), self::PUBLIC_ROUTES, true)
                && ! str_starts_with($r->uri(), 'api/v1/admin')
                // Candidater à la campagne d'un autre est le parcours normal.
                && $r->uri() !== 'api/v1/campaigns/{campaign}/candidacies'
                && array_intersect($r->parameterNames(), $params) !== [];
        });
        $this->assertGreaterThan(40, count($routes));

        foreach ($routes as $route) {
            $status = $this->asVisitor()->actingAs($this->stranger, 'web')->hit($route)->status();
            $this->assertContains($status, [403, 404], $this->key($route)." répond $status à un autre membre (IDOR)");
        }

        // Rien n'a changé pour les vrais propriétaires.
        $this->assertSame('in_progress', Campaign::find($this->ids['campaign'])->status);
        $this->assertSame('link_sent', CampaignCandidate::find($this->ids['candidate'])->status);
        $this->assertSame('open', DB::table('disputes')->value('status'));
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('sensitive_accesses', 0);
    }

    public function test_le_testeur_ne_peut_pas_utiliser_les_routes_du_developpeur(): void
    {
        $this->fixtures();
        $base = "/api/v1/campaigns/{$this->ids['campaign']}/candidates/{$this->ids['candidate']}";
        $this->actingAs($this->tester, 'web');

        $this->getJson("$base/testing-email")->assertNotFound();
        $this->postJson("$base/participation/validate")->assertNotFound();
        $this->assertContains($this->getJson("/api/v1/campaigns/{$this->ids['campaign']}/candidates")->status(), [403, 404]);
        $this->assertContains($this->putJson("/api/v1/campaigns/{$this->ids['campaign']}", ['title' => 'Piraté'])->status(), [403, 404]);
        $this->assertNotSame('Piraté', Campaign::find($this->ids['campaign'])->title);
    }

    // --- CSRF -------------------------------------------------------------

    public function test_une_requete_de_la_pwa_sans_jeton_csrf_est_refusee(): void
    {
        // Laravel ignore le CSRF pendant les tests : on rétablit la vérification réelle.
        config(['sanctum.middleware.validate_csrf_token' => EnforcedCsrf::class]);
        $user = User::factory()->create(['email' => 'csrf@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'csrf@example.com', 'password' => UserFactory::PASSWORD])
            ->assertStatus(419);
        $this->assertGuest('web');

        // Avec le jeton reçu de /sanctum/csrf-cookie, la même requête passe.
        $this->get('/sanctum/csrf-cookie')->assertNoContent();
        $token = session()->token();
        $this->withHeader('X-CSRF-TOKEN', $token)
            ->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => UserFactory::PASSWORD])
            ->assertOk();
    }

    // --- Limitation des tentatives ------------------------------------------

    public function test_la_connexion_est_bloquee_apres_cinq_echecs(): void
    {
        User::factory()->create(['email' => 'cible@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'cible@example.com', 'password' => 'mauvais'])->assertUnprocessable();
        }
        // Même le bon mot de passe est refusé pendant le blocage.
        $this->postJson('/api/v1/auth/login', ['email' => 'cible@example.com', 'password' => UserFactory::PASSWORD])
            ->assertStatus(429)->assertHeader('Retry-After');
        $this->assertGuest('web');
    }

    public function test_les_reponses_d_echec_ne_revelent_pas_si_le_compte_existe(): void
    {
        User::factory()->create(['email' => 'existe@example.com']);

        $known = $this->postJson('/api/v1/auth/login', ['email' => 'existe@example.com', 'password' => 'mauvais']);
        $unknown = $this->postJson('/api/v1/auth/login', ['email' => 'absent@example.com', 'password' => 'mauvais']);

        $this->assertSame($known->status(), $unknown->status());
        $this->assertSame($known->json('errors'), $unknown->json('errors'));
    }

    // --- XSS et injection -------------------------------------------------

    public function test_le_html_saisi_est_rendu_tel_quel_en_json_jamais_interprete(): void
    {
        $payload = '<script>alert(1)</script><img src=x onerror=alert(2)>';
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->putJson('/api/v1/me/profile', ['bio' => $payload])->assertOk();
        $response = $this->asVisitor()->getJson('/api/v1/profiles/'.$user->profile->username)->assertOk();

        // Réponse JSON (jamais du HTML) : la PWA React l'affiche comme du texte.
        $this->assertStringStartsWith('application/json', $response->headers->get('Content-Type'));
        $this->assertSame($payload, $response->json('data.bio'));
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_les_liens_dangereux_sont_refuses(): void
    {
        $this->fixtures();
        DB::table('campaign_candidates')->where('id', $this->ids['candidate'])->update(['status' => 'console_added']);
        $base = "/api/v1/campaigns/{$this->ids['campaign']}/candidates/{$this->ids['candidate']}/test-link";
        $this->actingAs($this->dev, 'web');

        foreach (['javascript:alert(1)', 'data:text/html,<script>alert(1)</script>', 'http://exemple.com', '//exemple.com/x', 'https://user:pass@exemple.com'] as $url) {
            $this->postJson($base, ['test_url' => $url])->assertUnprocessable()->assertJsonValidationErrors('test_url');
        }
        $this->assertDatabaseCount('test_invitations', 0);
    }

    public function test_la_recherche_resiste_a_l_injection_sql(): void
    {
        Campaign::factory()->published()->count(2)->create();

        foreach (["' OR 1=1 --", '%', '_', "\\'; DROP TABLE campaigns; --"] as $q) {
            $this->getJson('/api/v1/campaigns?q='.urlencode($q))->assertOk()->assertJsonCount(0, 'data');
        }
        $this->assertDatabaseCount('campaigns', 2);
    }

    // --- Affectation de masse ---------------------------------------------

    public function test_un_membre_ne_peut_pas_se_donner_de_role_ni_changer_son_statut(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->putJson('/api/v1/me/profile', [
            'bio' => 'Bonjour', 'roles' => ['admin'], 'role' => 'admin', 'status' => 'active',
            'email' => 'autre@example.com', 'email_verified_at' => null, 'reputation' => 100,
        ])->assertOk();

        $user->refresh();
        $this->assertSame(0, $user->roles()->count());
        $this->assertNotSame('autre@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }

    // --- Données protégées --------------------------------------------------

    public function test_les_donnees_privees_sont_chiffrees_en_base(): void
    {
        $this->fixtures();
        DB::table('campaign_candidates')->where('id', $this->ids['candidate'])->update(['status' => 'console_added']);
        $this->actingAs($this->dev, 'web')->postJson(
            "/api/v1/campaigns/{$this->ids['campaign']}/candidates/{$this->ids['candidate']}/test-link",
            ['test_url' => 'https://play.google.com/apps/testing/com.secret', 'instructions' => 'Code 4242'],
        )->assertOk();

        $email = DB::table('campaign_candidates')->where('id', $this->ids['candidate'])->value('testing_email');
        $invitation = DB::table('test_invitations')->first();
        $this->assertStringNotContainsString('secret@example.com', $email);
        $this->assertStringNotContainsString('com.secret', $invitation->test_url);
        $this->assertStringNotContainsString('4242', $invitation->instructions);
        // Le mot de passe n'est jamais stocké en clair.
        $this->assertTrue(password_get_info(DB::table('users')->where('id', $this->dev->id)->value('password'))['algo'] !== null);
    }

    public function test_les_reponses_privees_ne_sont_jamais_mises_en_cache_et_portent_les_en_tetes_de_securite(): void
    {
        $this->actingAs($this->dev, 'web')->getJson('/api/v1/me')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_les_erreurs_ne_devoilent_pas_le_detail_technique_en_production(): void
    {
        config(['app.debug' => false]);
        RouteFacade::get('/api/v1/_boom', fn () => throw new \RuntimeException('SQLSTATE secret'));

        $response = $this->getJson('/api/v1/_boom')->assertStatus(500);
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertArrayNotHasKey('trace', $response->json());
    }

    public function test_les_comptes_de_demonstration_ne_sont_jamais_crees_hors_du_poste_local(): void
    {
        $this->assertFalse(app()->environment('local'));
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'admin@testlinker.local']);
        $this->assertDatabaseMissing('users', ['email' => 'dev@testlinker.local']);
    }
}
