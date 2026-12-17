<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use App\Modules\Billing\Gateways\PaymentGateway;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Prestataire CinetPay, appels simulés (Http::fake) : signature des notifications et vérification du statut. */
class CinetPayGatewayTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'secret-de-test';

    private User $dev;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['billing.enabled' => true]);
        config(['billing.gateway' => 'cinetpay', 'billing.cinetpay' => [
            'base_url' => 'https://api-checkout.cinetpay.com',
            'api_key' => 'cle-api', 'site_id' => '123456', 'secret_key' => self::SECRET, 'channels' => 'ALL',
        ]]);
        $this->app->forgetInstance(PaymentGateway::class);
        $this->dev = User::factory()->create();
    }

    private function fakeApi(string $checkStatus = 'ACCEPTED', string $amount = '3000', string $currency = 'XOF'): void
    {
        Http::fake([
            'api-checkout.cinetpay.com/v2/payment/check' => Http::response([
                'code' => $checkStatus === 'ACCEPTED' ? '00' : '662',
                'message' => $checkStatus === 'ACCEPTED' ? 'SUCCES' : 'WAITING_CUSTOMER_PAYMENT',
                'data' => ['amount' => $amount, 'currency' => $currency, 'status' => $checkStatus, 'operator_id' => 'OP123', 'payment_method' => 'OM'],
            ]),
            'api-checkout.cinetpay.com/v2/payment' => Http::response([
                'code' => '201', 'message' => 'CREATED',
                'data' => ['payment_token' => 'tok', 'payment_url' => 'https://checkout.cinetpay.com/payment/tok'],
            ]),
        ]);
    }

    private function startCheckout(): string
    {
        $this->actingAs($this->dev, 'web')
            ->postJson('/api/v1/me/subscription/checkout', ['plan' => 'premium', 'period' => 'monthly'])
            ->assertCreated()
            ->assertJsonPath('data.checkout_url', 'https://checkout.cinetpay.com/payment/tok');

        return Payment::sole()->reference;
    }

    private function notify(string $reference, ?string $token = null): TestResponse
    {
        $fields = [
            'cpm_site_id' => '123456', 'cpm_trans_id' => $reference, 'cpm_trans_date' => '2026-12-17 10:00:00',
            'cpm_amount' => '3000', 'cpm_currency' => 'XOF', 'signature' => 'sig', 'payment_method' => 'OM',
            'cel_phone_num' => '0700000000', 'cpm_phone_prefixe' => '225', 'cpm_language' => 'fr', 'cpm_version' => 'V4',
            'cpm_payment_config' => 'SINGLE', 'cpm_page_action' => 'PAYMENT', 'cpm_custom' => '', 'cpm_designation' => '',
            'cpm_error_message' => 'SUCCES',
        ];
        $token ??= hash_hmac('sha256', implode('', $fields), self::SECRET);

        return $this->asVisitor()->withHeaders(['x-token' => $token, 'Origin' => '', 'Referer' => ''])
            ->post('/api/v1/billing/webhooks/cinetpay', $fields);
    }

    public function test_creation_de_la_transaction(): void
    {
        $this->fakeApi();
        $reference = $this->startCheckout();

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api-checkout.cinetpay.com/v2/payment'
            && $request['transaction_id'] === $reference
            && $request['amount'] === 3000
            && $request['currency'] === 'XOF'
            && $request['site_id'] === '123456'
            && str_ends_with($request['notify_url'], '/api/v1/billing/webhooks/cinetpay')
            && str_ends_with($request['return_url'], '/billing/return?reference='.$reference));
        $this->assertSame('pending', Payment::sole()->status);
    }

    public function test_notification_signee_puis_statut_verifie_active_le_premium(): void
    {
        $this->fakeApi();
        $reference = $this->startCheckout();

        $this->notify($reference)->assertOk();

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api-checkout.cinetpay.com/v2/payment/check'
            && $request['transaction_id'] === $reference);
        $payment = Payment::sole();
        $this->assertSame('succeeded', $payment->status);
        $this->assertSame('OP123', $payment->provider_ref);
        $this->assertSame('premium', Subscription::sole()->plan->code);
    }

    public function test_notification_falsifiee_refusee_sans_appel_au_prestataire(): void
    {
        $this->fakeApi();
        $reference = $this->startCheckout();

        $this->notify($reference, 'jeton-faux')->assertForbidden();

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/check'));
        $this->assertSame('pending', Payment::sole()->status);
    }

    public function test_paiement_en_attente_du_client_reste_en_attente(): void
    {
        $this->fakeApi('WAITING_FOR_CUSTOMER');
        $reference = $this->startCheckout();

        $this->notify($reference)->assertOk();

        $this->assertSame('pending', Payment::sole()->status);
        $this->assertSame(0, Subscription::count());
    }

    public function test_montant_different_refuse_l_activation(): void
    {
        $this->fakeApi('ACCEPTED', '100');
        $reference = $this->startCheckout();

        $this->notify($reference)->assertOk();

        $this->assertSame('failed', Payment::sole()->status);
        $this->assertSame('amount_mismatch', Payment::sole()->failure_reason);
        $this->assertSame(0, Subscription::count());
    }

    public function test_prestataire_indisponible(): void
    {
        Http::fake(['*' => Http::response(['code' => '609', 'message' => 'AUTH_NOT_FOUND'], 403)]);

        $this->actingAs($this->dev, 'web')
            ->postJson('/api/v1/me/subscription/checkout', ['plan' => 'premium', 'period' => 'monthly'])
            ->assertUnprocessable()->assertJsonValidationErrors('plan');
        $this->assertSame('failed', Payment::sole()->status);
    }
}
