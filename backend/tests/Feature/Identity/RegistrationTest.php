<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use App\Modules\Identity\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'username' => 'Awa_Dev',
            'email' => 'Awa@Example.com',
            'password' => 'un-mot-de-passe-solide',
            'password_confirmation' => 'un-mot-de-passe-solide',
            'country_code' => 'CI',
            'accept_terms' => true,
            'accept_privacy' => true,
        ], $overrides);
    }

    public function test_un_visiteur_peut_s_inscrire_et_recoit_un_email_de_verification(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.username', 'Awa_Dev')
            ->assertJsonPath('data.email', 'awa@example.com')
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonMissingPath('data.password');

        $user = User::firstWhere('email', 'awa@example.com');
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertNotSame('un-mot-de-passe-solide', $user->password, 'Le mot de passe doit être haché');
        $this->assertAuthenticatedAs($user, 'web');
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_le_lien_de_verification_pointe_vers_la_pwa(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/register', $this->payload())->assertCreated();
        $user = User::firstWhere('email', 'awa@example.com');

        Notification::assertSentTo($user, VerifyEmailNotification::class, function ($notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, 'http://localhost:5173/verify-email?') && str_contains($url, 'signature=');
        });
    }

    public function test_le_pseudonyme_est_unique_sans_tenir_compte_de_la_casse(): void
    {
        $other = User::factory()->create();
        $other->profile->update(['username' => 'awa_dev']);

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('username');
    }

    public function test_l_adresse_email_est_unique(): void
    {
        User::factory()->create(['email' => 'awa@example.com']);

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public static function invalidPayloads(): array
    {
        return [
            'pseudo trop court' => [['username' => 'ab'], 'username'],
            'pseudo avec espace' => [['username' => 'awa dev'], 'username'],
            'pseudo réservé' => [['username' => 'Admin'], 'username'],
            'email invalide' => [['email' => 'pas-un-email'], 'email'],
            'mot de passe trop court' => [['password' => 'court', 'password_confirmation' => 'court'], 'password'],
            'confirmation différente' => [['password_confirmation' => 'autre-chose-123'], 'password'],
            'pays inconnu' => [['country_code' => 'XX'], 'country_code'],
            'CGU non acceptées' => [['accept_terms' => false], 'accept_terms'],
            'confidentialité non acceptée' => [['accept_privacy' => false], 'accept_privacy'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_les_donnees_invalides_sont_refusees(array $override, string $field): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload($override))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_les_messages_d_erreur_sont_traduits(): void
    {
        $this->withHeader('Accept-Language', 'fr')
            ->postJson('/api/v1/auth/register', $this->payload(['username' => 'ab']))
            ->assertJsonPath('errors.username.0', 'Le pseudonyme doit contenir 3 à 30 caractères : lettres, chiffres, tirets ou _.');

        $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/auth/register', $this->payload(['username' => 'ab']))
            ->assertJsonPath('errors.username.0', 'The username must be 3 to 30 characters: letters, digits, dashes or _.');
    }
}
