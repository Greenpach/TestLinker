<?php

namespace Tests\Feature\Moderation;

use App\Models\User;
use App\Modules\Billing\Models\Plan;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Models\Conversation;
use App\Modules\Community\Models\Message;
use App\Modules\Community\Models\Report;
use App\Modules\Identity\Models\Role;
use App\Modules\Moderation\Models\AdminLog;
use App\Modules\Moderation\Notifications\AccountStatusChanged;
use App\Modules\Moderation\Notifications\ReportHandled;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Database\Factories\UserFactory;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Lot 7 : toutes les routes /admin sont protégées, et chaque décision est journalisée. */
class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = $this->staff('admina', Role::ADMIN);
        $this->moderator = $this->staff('modo', Role::MODERATOR);
    }

    private function member(string $username, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->profile->update(['username' => $username]);

        return $user->fresh('profile');
    }

    private function staff(string $username, string $role): User
    {
        $user = $this->member($username);
        $user->roles()->attach(Role::where('name', $role)->first());

        return $user->fresh(['profile', 'roles']);
    }

    private function as(User $user): static
    {
        $this->asVisitor();

        return $this->actingAs($user, 'web');
    }

    /** @return list<Route> */
    private function adminRoutes(): array
    {
        return array_values(array_filter(
            RouteFacade::getRoutes()->getRoutes(),
            fn (Route $route) => str_starts_with($route->uri(), 'api/v1/admin'),
        ));
    }

    private function callRoute(Route $route): TestResponse
    {
        $uri = preg_replace('/\{role\}/', 'moderator', $route->uri());
        $uri = preg_replace('/\{[a-z_]+\}/', '1', $uri);
        $method = collect($route->methods())->first(fn ($m) => $m !== 'HEAD');

        return $this->json($method, '/'.$uri);
    }

    public function test_toutes_les_routes_admin_refusent_les_visiteurs_et_les_membres(): void
    {
        $routes = $this->adminRoutes();
        $this->assertGreaterThanOrEqual(14, count($routes));
        $member = $this->member('lambda');

        foreach ($routes as $route) {
            $this->asVisitor();
            $this->callRoute($route)->assertUnauthorized();
            $this->as($member);
            $this->callRoute($route)->assertForbidden();
        }
    }

    public function test_un_compte_suspendu_meme_admin_n_accede_plus_a_l_administration(): void
    {
        DB::table('users')->where('id', $this->admin->id)->update(['status' => User::STATUS_SUSPENDED]);
        $this->as($this->admin->fresh())->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }

    public function test_le_moderateur_n_a_que_ses_permissions(): void
    {
        $member = $this->member('lambda');
        $this->as($this->moderator);

        $this->getJson('/api/v1/admin/dashboard')->assertOk()->assertJsonMissingPath('data.billing');
        $this->getJson('/api/v1/admin/users')->assertOk();
        $this->getJson("/api/v1/admin/users/{$member->id}")->assertOk()->assertJsonMissingPath('data.email');
        $this->getJson('/api/v1/admin/reports')->assertOk();

        $this->postJson("/api/v1/admin/users/{$member->id}/suspend", ['reason' => 'x'])->assertForbidden();
        $this->getJson('/api/v1/admin/staff')->assertForbidden();
        $this->getJson('/api/v1/admin/plans')->assertForbidden();
        $this->getJson('/api/v1/admin/audit-logs')->assertForbidden();
        $this->assertSame(User::STATUS_ACTIVE, $member->fresh()->status);
    }

    public function test_le_profil_indique_l_acces_a_l_administration(): void
    {
        $this->as($this->moderator)->getJson('/api/v1/me')->assertJsonPath('data.is_staff', true)
            ->assertJsonPath('data.permissions', collect(RolesAndPermissionsSeeder::MODERATOR_PERMISSIONS)->sort()->values()->all());
        $this->as($this->member('lambda'))->getJson('/api/v1/me')->assertJsonPath('data.is_staff', false)->assertJsonPath('data.permissions', []);
    }

    public function test_tableau_de_bord_de_l_administrateur(): void
    {
        $this->member('lambda', ['status' => User::STATUS_SUSPENDED]);
        Campaign::factory()->status('pending_moderation')->create();
        $published = Campaign::factory()->published()->create();
        CampaignCandidate::factory()->status('selected')->create(['campaign_id' => $published->id]);
        CampaignCandidate::factory()->status('pending')->create(['campaign_id' => $published->id]);

        $this->as($this->admin)->getJson('/api/v1/admin/dashboard')->assertOk()
            ->assertJsonPath('data.users.suspended', 1)
            // L'administrateur vient de se connecter : il compte parmi les membres actifs.
            ->assertJsonPath('data.users.active_30d', 1)
            ->assertJsonPath('data.users.developers_active', 1)
            ->assertJsonPath('data.users.testers_active', 1)
            ->assertJsonPath('data.applications', 2)
            ->assertJsonPath('data.campaigns.in_progress', 0)
            ->assertJsonPath('data.recruitment.candidacies', 2)
            ->assertJsonPath('data.recruitment.tests_started', 0)
            ->assertJsonPath('data.campaigns.pending_moderation', 1)
            ->assertJsonPath('data.campaigns.public', 1)
            ->assertJsonPath('data.reports_open', 0)
            // Paiement désactivé par défaut (tout est gratuit) : pas de bloc abonnements.
            ->assertJsonMissingPath('data.billing');

        config(['billing.enabled' => true]);
        $this->getJson('/api/v1/admin/dashboard')->assertOk()->assertJsonPath('data.billing.premium_active', 0);
    }

    public function test_recherche_des_membres(): void
    {
        $this->member('carla_dev', ['email' => 'carla@example.com']);
        $this->member('bruno', ['status' => User::STATUS_BANNED]);

        $this->as($this->moderator)->getJson('/api/v1/admin/users?q=carla_')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.username', 'carla_dev');
        // Recherche par e-mail : réservée à qui peut voir les e-mails.
        $this->getJson('/api/v1/admin/users?q=carla@example.com')->assertOk()->assertJsonCount(0, 'data');
        $this->as($this->admin)->getJson('/api/v1/admin/users?q=carla@example.com')->assertOk()->assertJsonPath('data.0.email', 'carla@example.com');
        $this->getJson('/api/v1/admin/users?status=banned')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/admin/users?staff=1')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_suspendre_jusqu_a_une_date_deconnecte_le_membre_puis_la_suspension_se_leve(): void
    {
        Notification::fake();
        $member = $this->member('lambda');
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $member->id, 'payload' => '', 'last_activity' => time()]);

        $this->as($this->admin)->postJson("/api/v1/admin/users/{$member->id}/suspend", ['until' => now()->subDay()->toIso8601String(), 'reason' => 'Spam'])
            ->assertUnprocessable()->assertJsonValidationErrors('until');
        $this->postJson("/api/v1/admin/users/{$member->id}/suspend", ['reason' => ''])->assertJsonValidationErrors('reason');

        $this->postJson("/api/v1/admin/users/{$member->id}/suspend", ['until' => now()->addDays(3)->toIso8601String(), 'reason' => 'Messages abusifs'])
            ->assertOk()->assertJsonPath('data.status', 'suspended')->assertJsonPath('data.details.sanctions.0.type', 'suspension');

        $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
        $this->assertDatabaseHas('status_histories', ['entity_type' => 'user', 'entity_id' => $member->id, 'to_status' => 'suspended', 'actor_id' => $this->admin->id]);
        $this->assertDatabaseHas('admin_logs', ['action' => 'user.suspended', 'target_type' => 'user', 'target_id' => $member->id, 'actor_id' => $this->admin->id]);
        Notification::assertSentTo($member, AccountStatusChanged::class, fn ($n) => $n->kind === 'suspended');

        $this->as($member->fresh())->getJson('/api/v1/me')->assertForbidden();

        // Avant la date : la tâche ne lève rien ; après : le membre est rétabli.
        $this->artisan('moderation:lift-expired')->assertSuccessful();
        $this->assertSame('suspended', $member->fresh()->status);
        $this->travel(4)->days();
        $this->artisan('moderation:lift-expired')->assertSuccessful();
        $this->assertSame('active', $member->fresh()->status);
        $this->assertDatabaseHas('admin_logs', ['action' => 'user.suspension_expired', 'target_id' => $member->id, 'actor_id' => null]);
        Notification::assertSentTo($member, AccountStatusChanged::class, fn ($n) => $n->kind === 'reinstated');
    }

    public function test_une_suspension_terminee_est_levee_a_la_connexion(): void
    {
        $member = $this->member('lambda', ['email' => 'lambda@example.com']);
        $this->as($this->admin)->postJson("/api/v1/admin/users/{$member->id}/suspend", ['until' => now()->addHour()->toIso8601String(), 'reason' => 'Spam'])->assertOk();
        $this->asVisitor();

        $this->postJson('/api/v1/auth/login', ['email' => 'lambda@example.com', 'password' => UserFactory::PASSWORD])->assertUnprocessable();
        $this->travel(2)->hours();
        $this->postJson('/api/v1/auth/login', ['email' => 'lambda@example.com', 'password' => UserFactory::PASSWORD])->assertOk();
    }

    public function test_bannir_suspend_les_campagnes_publiques_puis_retablir(): void
    {
        Notification::fake();
        $published = Campaign::factory()->published()->create();
        $draft = Campaign::factory()->create(['application_id' => $published->application_id]);
        $owner = $published->owner();

        $this->as($this->admin)->postJson("/api/v1/admin/users/{$owner->id}/ban", ['reason' => 'Arnaque avérée'])
            ->assertOk()->assertJsonPath('data.status', 'banned');
        $this->assertSame('suspended', $published->fresh()->status);
        $this->assertSame($draft->status, $draft->fresh()->status);
        $log = AdminLog::query()->where('action', 'user.banned')->firstOrFail();
        $this->assertSame(1, $log->payload['campaigns_suspended']);

        $this->postJson("/api/v1/admin/users/{$owner->id}/reinstate", ['reason' => 'Erreur'])->assertOk()->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.details.sanctions.0.lift_reason', 'Erreur');
        // Les campagnes ne sont pas rétablies automatiquement.
        $this->assertSame('suspended', $published->fresh()->status);
        $this->postJson("/api/v1/admin/users/{$owner->id}/reinstate", ['reason' => 'Encore'])->assertUnprocessable();
    }

    public function test_on_ne_sanctionne_ni_soi_meme_ni_un_administrateur(): void
    {
        $other = $this->staff('admin2', Role::ADMIN);
        $this->as($this->admin);

        $this->postJson("/api/v1/admin/users/{$this->admin->id}/ban", ['reason' => 'x'])->assertUnprocessable();
        $this->postJson("/api/v1/admin/users/{$other->id}/suspend", ['reason' => 'x'])->assertUnprocessable();
        $this->getJson('/api/v1/admin/users/999999')->assertNotFound();
        $this->assertSame('active', $other->fresh()->status);
    }

    private function reportedMessage(): array
    {
        $candidate = CampaignCandidate::factory()->create();
        $dev = $candidate->campaign->owner();
        $tester = $candidate->user;
        $conversation = Conversation::create(['campaign_candidate_id' => $candidate->id]);
        $conversation->participants()->attach([$dev->id, $tester->id]);
        $message = new Message(['body' => 'Envoyez 5000 F sur ce numéro pour être sélectionné']);
        $message->conversation_id = $conversation->id;
        $message->sender_id = $dev->id;
        $message->save();

        return [$message, $dev, $tester];
    }

    public function test_traiter_un_signalement_clot_les_signalements_du_meme_contenu_et_previent_leurs_auteurs(): void
    {
        Notification::fake();
        [$message, $dev, $tester] = $this->reportedMessage();
        $this->as($tester)->postJson('/api/v1/reports', ['type' => 'message', 'id' => (string) $message->id, 'reason' => 'scam'])->assertCreated();
        $other = $this->member('autre');
        $this->as($other)->postJson('/api/v1/reports', ['type' => 'user', 'id' => $dev->profile->username, 'reason' => 'abuse'])->assertCreated();
        $first = Report::query()->where('reportable_type', 'message')->firstOrFail();
        $dup = new Report;
        $dup->forceFill(['reporter_id' => $other->id, 'reportable_type' => 'message', 'reportable_id' => $message->id, 'reason' => 'spam'])->save();

        $this->as($this->moderator);
        $list = $this->getJson('/api/v1/admin/reports?type=message')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.open_reports_on_target', 2)
            ->assertJsonPath('data.0.target.sender.username', $dev->profile->username);
        $this->assertArrayNotHasKey('body', $list->json('data.0.target'));

        $this->getJson("/api/v1/admin/reports/{$first->id}")->assertOk()->assertJsonPath('data.target.body', $message->body);
        $this->assertDatabaseHas('sensitive_accesses', ['actor_id' => $this->moderator->id, 'action' => 'message.view_report', 'subject_id' => $message->id]);

        $this->postJson("/api/v1/admin/reports/{$first->id}/resolve", [])->assertJsonValidationErrors('resolution');
        $this->postJson("/api/v1/admin/reports/{$first->id}/resolve", ['resolution' => 'Demande de paiement interdite, compte suspendu.'])
            ->assertOk()->assertJsonPath('data.status', 'resolved')->assertJsonPath('meta.reports_closed', 2);

        $this->assertSame('resolved', $dup->fresh()->status);
        $this->assertSame('open', Report::query()->where('reportable_type', 'user')->value('status'));
        Notification::assertSentTo($tester, ReportHandled::class);
        Notification::assertSentTo($other, ReportHandled::class);
        $this->assertDatabaseHas('admin_logs', ['action' => 'report.resolved', 'target_type' => 'report', 'target_id' => $first->id]);

        $this->postJson("/api/v1/admin/reports/{$first->id}/dismiss", ['resolution' => 'x'])->assertUnprocessable();
        $this->getJson('/api/v1/admin/reports?status=resolved')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_donner_et_retirer_le_role_de_moderateur(): void
    {
        $member = $this->member('futur_modo');
        $this->as($this->admin);

        $this->getJson('/api/v1/admin/staff')->assertOk()->assertJsonCount(2, 'data');
        $this->postJson("/api/v1/admin/users/{$member->id}/roles", ['role' => 'admin'])->assertUnprocessable();
        $this->postJson("/api/v1/admin/users/{$member->id}/roles", ['role' => 'moderator'])->assertOk()->assertJsonPath('data.roles', ['moderator']);
        $this->assertTrue($member->fresh()->hasPermission('reports.handle'));
        $this->assertDatabaseHas('admin_logs', ['action' => 'role.granted', 'target_id' => $member->id]);

        $this->deleteJson("/api/v1/admin/users/{$member->id}/roles/admin")->assertNotFound();
        $this->deleteJson("/api/v1/admin/users/{$member->id}/roles/moderator")->assertOk()->assertJsonPath('data.roles', []);
        $this->assertDatabaseHas('admin_logs', ['action' => 'role.revoked', 'target_id' => $member->id]);

        $banned = $this->member('banni', ['status' => User::STATUS_BANNED]);
        $this->postJson("/api/v1/admin/users/{$banned->id}/roles", ['role' => 'moderator'])->assertUnprocessable();
    }

    public function test_modifier_une_offre_est_journalise_et_l_offre_gratuite_reste_gratuite(): void
    {
        $premium = Plan::query()->where('code', Plan::PREMIUM)->firstOrFail();
        $free = Plan::query()->where('code', Plan::FREE)->firstOrFail();
        $payload = ['name_fr' => 'Premium', 'name_en' => 'Premium', 'max_active_campaigns' => 12, 'price_monthly' => 3500, 'price_yearly' => 35000, 'is_active' => true];
        $this->as($this->admin);

        $this->getJson('/api/v1/admin/plans')->assertOk()->assertJsonCount(2, 'data');
        $this->putJson("/api/v1/admin/plans/{$premium->id}", [...$payload, 'price_monthly' => 3502])->assertJsonValidationErrors('price_monthly');
        $this->putJson("/api/v1/admin/plans/{$premium->id}", $payload)->assertOk()->assertJsonPath('data.max_active_campaigns', 12)->assertJsonPath('data.price_monthly', 3500);
        $log = AdminLog::query()->where('action', 'plan.updated')->firstOrFail();
        $this->assertSame(['from' => 10, 'to' => 12], $log->payload['changes']['max_active_campaigns']);
        // La page publique des offres n'existe que si le paiement est réactivé (tout est gratuit pour le moment).
        $this->getJson('/api/v1/plans')->assertNotFound();
        config(['billing.enabled' => true]);
        $this->getJson('/api/v1/plans')->assertOk()->assertJsonFragment(['max_active_campaigns' => 12]);

        $this->putJson("/api/v1/admin/plans/{$free->id}", [...$payload, 'name_fr' => 'Gratuit', 'name_en' => 'Free', 'max_active_campaigns' => 3])
            ->assertJsonValidationErrors('price_monthly');
        $this->putJson("/api/v1/admin/plans/{$free->id}", ['name_fr' => 'Gratuit', 'name_en' => 'Free', 'max_active_campaigns' => 3, 'price_monthly' => 0, 'price_yearly' => 0, 'is_active' => true])
            ->assertOk()->assertJsonPath('data.max_active_campaigns', 3);
    }

    public function test_le_journal_d_audit_reunit_les_decisions_de_moderation(): void
    {
        Notification::fake();
        $campaign = Campaign::factory()->status('pending_moderation')->create();
        $this->as($this->moderator)->postJson("/api/v1/moderation/campaigns/{$campaign->id}/approve")->assertOk();

        $this->as($this->admin)->getJson('/api/v1/admin/audit-logs')->assertOk()
            ->assertJsonPath('data.0.action', 'campaign.published')
            ->assertJsonPath('data.0.actor', 'modo')
            ->assertJsonPath('data.0.target', ['type' => 'campaign', 'id' => $campaign->id])
            ->assertJsonPath('data.0.payload.from', 'pending_moderation');
        $this->getJson('/api/v1/admin/audit-logs?action=campaign')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/admin/audit-logs?action=user')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/admin/audit-logs?actor=admina')->assertJsonCount(0, 'data');

        $this->expectException(\LogicException::class);
        AdminLog::query()->firstOrFail()->delete();
    }

    public function test_commande_admin_grant(): void
    {
        $member = $this->member('chef', ['email' => 'chef@example.com']);

        $this->artisan('admin:grant', ['email' => 'inconnu@example.com'])->assertFailed();
        $this->artisan('admin:grant', ['email' => 'chef@example.com'])->assertSuccessful();
        $this->assertTrue($member->fresh()->hasRole(Role::ADMIN));
        $this->artisan('admin:grant', ['email' => 'chef@example.com', '--revoke' => true])->assertSuccessful();
        $this->assertFalse($member->fresh()->hasRole(Role::ADMIN));
    }
}
