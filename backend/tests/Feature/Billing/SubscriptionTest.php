<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use App\Modules\Billing\Gateways\FakeGateway;
use App\Modules\Billing\Gateways\PaymentGateway;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Notifications\BillingUpdate;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Lot 6 : offres, abonnements, prestataire simulé. Le Premium n'est activé qu'après confirmation du prestataire.
 */
class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private User $dev;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['billing.enabled' => true]);
        $this->dev = User::factory()->create();
    }

    private function checkout(string $period = 'monthly', ?User $as = null): TestResponse
    {
        return $this->actingAs($as ?? $this->dev, 'web')
            ->postJson('/api/v1/me/subscription/checkout', ['plan' => 'premium', 'period' => $period]);
    }

    /** Réponse simulée du client sur la page de paiement (« paid » ou « refused »). */
    private function decide(string $reference, string $outcome): TestResponse
    {
        return $this->get(URL::temporarySignedRoute('billing.fake-decide', now()->addHour(), [
            'reference' => $reference, 'outcome' => $outcome, 'return' => 'http://localhost:5173/billing/return?reference='.$reference,
        ]));
    }

    private function fakeWebhook(string $reference): TestResponse
    {
        return $this->asVisitor()->withHeader('x-signature', hash_hmac('sha256', $reference, config('app.key')))
            ->postJson('/api/v1/billing/webhooks/fake', ['reference' => $reference]);
    }

    private function subscribe(string $period = 'monthly'): string
    {
        $reference = $this->checkout($period)->assertCreated()->json('data.payment.reference');
        $this->decide($reference, 'paid')->assertRedirect('http://localhost:5173/billing/return?reference='.$reference);

        return $reference;
    }

    public function test_les_offres_sont_publiques(): void
    {
        $this->getJson('/api/v1/plans')->assertOk()
            ->assertJsonPath('data.0.code', 'free')
            ->assertJsonPath('data.0.max_active_campaigns', 2)
            ->assertJsonPath('data.1.code', 'premium')
            ->assertJsonPath('data.1.price_monthly', '3000.00')
            ->assertJsonPath('data.1.currency', 'XOF');
    }

    public function test_un_membre_est_en_offre_gratuite_par_defaut(): void
    {
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);
        Campaign::factory()->for($app)->status('published')->create();

        $this->actingAs($this->dev, 'web')->getJson('/api/v1/me/subscription')->assertOk()
            ->assertJsonPath('data.plan.code', 'free')
            ->assertJsonPath('data.subscription', null)
            ->assertJsonPath('data.usage.active_campaigns', 1)
            ->assertJsonPath('data.usage.max_active_campaigns', 2);
    }

    public function test_le_retour_du_navigateur_n_active_jamais_le_premium(): void
    {
        $response = $this->checkout()->assertCreated()
            ->assertJsonPath('data.payment.status', 'pending')
            ->assertJsonPath('data.payment.amount', '3000.00');
        $reference = $response->json('data.payment.reference');
        $this->assertStringContainsString('/billing/fake-checkout/'.$reference, $response->json('data.checkout_url'));

        // Le membre revient sur la PWA sans que le prestataire ait confirmé : rien n'est activé.
        $this->getJson("/api/v1/me/payments/{$reference}")->assertOk()->assertJsonPath('data.status', 'pending');
        $this->getJson('/api/v1/me/subscription')->assertJsonPath('data.plan.code', 'free');
        $this->assertSame(0, Subscription::count());
    }

    public function test_paiement_confirme_par_le_prestataire_active_le_premium_et_le_quota(): void
    {
        $this->travelTo(now()->startOfDay()->setDate(2026, 12, 17));
        $reference = $this->subscribe();

        $this->getJson("/api/v1/me/payments/{$reference}")->assertJsonPath('data.status', 'succeeded');
        $this->getJson('/api/v1/me/subscription')->assertOk()
            ->assertJsonPath('data.plan.code', 'premium')
            ->assertJsonPath('data.subscription.period', 'monthly')
            ->assertJsonPath('data.subscription.ends_at', '2027-01-17T00:00:00Z')
            ->assertJsonPath('data.usage.max_active_campaigns', 10);
        Notification::assertSentTo($this->dev, BillingUpdate::class, fn ($n) => $n->event === 'subscription.activated');

        // Le quota Premium permet une troisième campagne active.
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);
        Campaign::factory()->for($app)->count(2)->status('published')->create();
        $third = Campaign::factory()->for($app)->create();
        $this->actingAs($this->dev, 'web')->postJson("/api/v1/campaigns/{$third->id}/publish", ['compliance_accepted' => true])
            ->assertOk();
        $this->assertSame('pending_moderation', $third->fresh()->status);
    }

    public function test_paiement_refuse_n_active_rien(): void
    {
        $reference = $this->checkout()->json('data.payment.reference');
        $this->decide($reference, 'refused')->assertRedirect();

        $this->assertSame('failed', Payment::where('reference', $reference)->value('status'));
        $this->assertSame(0, Subscription::count());
        Notification::assertSentTo($this->dev, BillingUpdate::class, fn ($n) => $n->event === 'payment.failed');
    }

    public function test_webhook_signe_idempotent_et_webhook_falsifie_refuse(): void
    {
        $reference = $this->checkout()->json('data.payment.reference');

        $this->asVisitor()->withHeader('x-signature', 'faux')
            ->postJson('/api/v1/billing/webhooks/fake', ['reference' => $reference])->assertForbidden();
        $this->postJson('/api/v1/billing/webhooks/cinetpay', ['cpm_trans_id' => $reference])->assertNotFound();

        // Le client a payé : le prestataire notifie deux fois, une seule période est activée.
        FakeGateway::decide($reference, 'paid');
        $this->fakeWebhook($reference)->assertOk();
        $endsAt = Subscription::sole()->ends_at;
        $this->fakeWebhook($reference)->assertOk();

        $this->assertSame(1, Subscription::count());
        $this->assertTrue($endsAt->equalTo(Subscription::sole()->ends_at));
        Notification::assertSentToTimes($this->dev, BillingUpdate::class, 1);
    }

    public function test_repayer_prolonge_la_periode_en_cours(): void
    {
        $this->travelTo(now()->startOfDay()->setDate(2026, 12, 17));
        $this->subscribe('monthly');
        $this->travel(10)->days();
        $this->subscribe('yearly');

        $subscription = Subscription::sole();
        $this->assertSame('2028-01-17', $subscription->ends_at->toDateString());
        $this->assertSame(2, $subscription->payments()->count());
    }

    public function test_paiement_d_un_autre_membre_introuvable_et_garde_fous(): void
    {
        $reference = $this->checkout()->json('data.payment.reference');
        $other = User::factory()->create();
        $this->asVisitor()->actingAs($other, 'web')->getJson("/api/v1/me/payments/{$reference}")->assertNotFound();

        $this->asVisitor()->postJson('/api/v1/me/subscription/checkout', ['plan' => 'premium', 'period' => 'monthly'])->assertUnauthorized();
        $this->actingAs($other, 'web')->postJson('/api/v1/me/subscription/checkout', ['plan' => 'free', 'period' => 'monthly'])
            ->assertUnprocessable()->assertJsonValidationErrors('plan');
        $this->postJson('/api/v1/me/subscription/checkout', ['plan' => 'premium', 'period' => 'weekly'])
            ->assertUnprocessable()->assertJsonValidationErrors('period');

        $unverified = User::factory()->create(['email_verified_at' => null]);
        $this->asVisitor()->checkout(as: $unverified)->assertUnprocessable()->assertJsonValidationErrors('plan');
    }

    public function test_fin_de_periode_rappel_puis_retour_a_l_offre_gratuite(): void
    {
        $this->subscribe();
        $app = Application::factory()->create(['owner_id' => $this->dev->id]);
        Campaign::factory()->for($app)->count(3)->status('published')->create();

        $this->travel(25)->days();
        $this->artisan('billing:maintain')->assertSuccessful();
        Notification::assertSentTo($this->dev, BillingUpdate::class, fn ($n) => $n->event === 'subscription.expiring');
        $this->artisan('billing:maintain')->assertSuccessful();
        Notification::assertSentToTimes($this->dev, BillingUpdate::class, 2); // activé + un seul rappel

        $this->travel(10)->days();
        $this->artisan('billing:maintain')->assertSuccessful();
        $this->assertSame('expired', Subscription::sole()->status);
        Notification::assertSentTo($this->dev, BillingUpdate::class, fn ($n) => $n->event === 'subscription.expired');

        // Les campagnes en cours continuent, mais une nouvelle soumission respecte le quota gratuit.
        $this->assertSame(3, Campaign::where('status', 'published')->count());
        $draft = Campaign::factory()->for($app)->create();
        $this->actingAs($this->dev, 'web')->postJson("/api/v1/campaigns/{$draft->id}/publish", ['compliance_accepted' => true])
            ->assertUnprocessable();
        $this->getJson('/api/v1/me/subscription')->assertJsonPath('data.plan.code', 'free');
    }

    public function test_paiement_sans_reponse_abandonne_apres_le_delai(): void
    {
        $reference = $this->checkout()->json('data.payment.reference');
        $this->travel(49)->hours();
        $this->artisan('billing:maintain')->assertSuccessful();

        $this->assertSame('cancelled', Payment::where('reference', $reference)->value('status'));
    }

    public function test_la_page_simulee_est_introuvable_avec_un_vrai_prestataire(): void
    {
        $reference = $this->checkout()->json('data.payment.reference');
        config(['billing.gateway' => 'cinetpay']);
        $this->app->forgetInstance(PaymentGateway::class);

        $this->decide($reference, 'paid')->assertNotFound();
        $this->assertSame(0, Subscription::count());
    }
}
