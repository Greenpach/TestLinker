<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use App\Modules\Billing\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Paiement désactivé (par défaut, décision du 17/12/2026) : aucune offre payante, aucun paiement possible. */
class BillingDisabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_aucune_route_de_paiement_n_est_ouverte(): void
    {
        $this->assertFalse(config('billing.enabled'));
        $user = User::factory()->create();

        $this->getJson('/api/v1/plans')->assertNotFound();
        $this->postJson('/api/v1/billing/webhooks/fake', ['reference' => 'TL123'])->assertNotFound();
        $this->actingAs($user, 'web')->postJson('/api/v1/me/subscription/checkout', ['plan' => 'premium', 'period' => 'monthly'])
            ->assertNotFound();
        $this->getJson('/api/v1/me/payments/TL0123456789')->assertNotFound();
        $this->assertSame(0, Payment::count());
    }

    public function test_le_quota_le_plus_haut_s_applique_a_tous(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->getJson('/api/v1/me/subscription')->assertOk()
            ->assertJsonPath('data.billing_enabled', false)
            ->assertJsonPath('data.plan', null)
            ->assertJsonPath('data.subscription', null)
            ->assertJsonPath('data.usage.max_active_campaigns', 10);
    }
}
