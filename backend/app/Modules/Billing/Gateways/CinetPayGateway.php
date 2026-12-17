<?php

namespace App\Modules\Billing\Gateways;

use App\Models\User;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * CinetPay (Côte d'Ivoire) : mobile money (Orange, MTN, Moov, Wave) et carte bancaire, en XOF.
 * Documentation : https://docs.cinetpay.com/api/1.0-en/checkout/initialisation
 *
 * - La notification (webhook) ne porte pas le statut : on vérifie toujours avec /v2/payment/check.
 * - La notification est signée (en-tête x-token, HMAC SHA256 avec la clé secrète).
 */
class CinetPayGateway implements PaymentGateway
{
    /** Champs signés, dans l'ordre imposé par CinetPay. */
    private const SIGNED_FIELDS = [
        'cpm_site_id', 'cpm_trans_id', 'cpm_trans_date', 'cpm_amount', 'cpm_currency', 'signature',
        'payment_method', 'cel_phone_num', 'cpm_phone_prefixe', 'cpm_language', 'cpm_version',
        'cpm_payment_config', 'cpm_page_action', 'cpm_custom', 'cpm_designation', 'cpm_error_message',
    ];

    public function __construct(private readonly array $config) {}

    public function name(): string
    {
        return 'cinetpay';
    }

    public function createCheckout(Payment $payment, User $user, string $returnUrl, string $notifyUrl): CheckoutSession
    {
        $payment->loadMissing('plan');
        $username = $user->profile?->username ?? 'membre';

        $response = $this->post('/v2/payment', [
            'transaction_id' => $payment->reference,
            'amount' => (int) round((float) $payment->amount),
            'currency' => $payment->currency,
            // Sans caractères spéciaux (#, /, $, _, &), refusés par CinetPay.
            'description' => 'Abonnement '.$payment->plan->name_fr.' '.($payment->period === 'yearly' ? 'annuel' : 'mensuel'),
            'notify_url' => $notifyUrl,
            'return_url' => $returnUrl,
            'channels' => $this->config['channels'] ?? 'ALL',
            'lang' => $user->locale === 'en' ? 'en' : 'fr',
            'metadata' => (string) $payment->id,
            'customer_id' => (string) $user->id,
            'customer_name' => $username,
            'customer_surname' => $username,
            'customer_email' => $user->email,
            'customer_country' => $user->country_code,
        ]);

        $url = $response['data']['payment_url'] ?? null;
        if (($response['code'] ?? null) !== '201' || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new GatewayUnavailable('cinetpay: '.($response['message'] ?? 'unexpected response'));
        }

        return new CheckoutSession($url, $response['data']['payment_token'] ?? null);
    }

    public function referenceFromNotification(Request $request): string
    {
        $secret = (string) ($this->config['secret_key'] ?? '');
        $token = (string) $request->header('x-token', '');
        if ($secret === '' || $token === '') {
            throw new InvalidNotification('missing token');
        }

        $data = implode('', array_map(fn (string $field) => (string) $request->input($field, ''), self::SIGNED_FIELDS));
        if (! hash_equals(hash_hmac('sha256', $data, $secret), $token)) {
            throw new InvalidNotification('bad token');
        }
        if ((string) $request->input('cpm_site_id') !== (string) ($this->config['site_id'] ?? '')) {
            throw new InvalidNotification('unknown site');
        }

        return (string) $request->input('cpm_trans_id');
    }

    public function fetchStatus(Payment $payment): GatewayStatus
    {
        $response = $this->post('/v2/payment/check', ['transaction_id' => $payment->reference]);
        $data = $response['data'] ?? [];
        $providerStatus = (string) ($data['status'] ?? '');

        $status = match (true) {
            ($response['code'] ?? null) === '00' && $providerStatus === 'ACCEPTED' => PaymentStatus::Succeeded,
            $providerStatus === 'REFUSED', in_array($response['message'] ?? '', ['TRANSACTION_CANCEL', 'PAYMENT_FAILED'], true) => PaymentStatus::Failed,
            // WAITING_FOR_CUSTOMER, PENDING… : ne jamais conclure à un échec trop tôt.
            default => PaymentStatus::Pending,
        };

        return new GatewayStatus(
            status: $status,
            amount: isset($data['amount']) ? (string) $data['amount'] : null,
            currency: $data['currency'] ?? null,
            providerRef: $data['operator_id'] ?? null,
            reason: $status === PaymentStatus::Failed ? (string) ($response['message'] ?? 'refused') : null,
            raw: array_intersect_key($data, array_flip(['amount', 'currency', 'status', 'payment_method', 'operator_id', 'payment_date'])) + ['code' => $response['code'] ?? null, 'message' => $response['message'] ?? null],
        );
    }

    private function post(string $path, array $body): array
    {
        if (empty($this->config['api_key']) || empty($this->config['site_id'])) {
            throw new GatewayUnavailable('cinetpay: missing credentials');
        }

        try {
            $response = Http::baseUrl($this->config['base_url'] ?? 'https://api-checkout.cinetpay.com')
                ->asJson()->acceptJson()->timeout(15)
                ->withUserAgent('TestLinker')
                ->post($path, ['apikey' => $this->config['api_key'], 'site_id' => $this->config['site_id']] + $body);
        } catch (ConnectionException $e) {
            throw new GatewayUnavailable('cinetpay: '.$e->getMessage(), previous: $e);
        }

        // CinetPay répond parfois avec un code HTTP d'erreur et un corps JSON utile (ex. transaction refusée).
        $json = $response->json();
        if (! is_array($json)) {
            throw new GatewayUnavailable('cinetpay: http '.$response->status());
        }

        return $json;
    }
}
