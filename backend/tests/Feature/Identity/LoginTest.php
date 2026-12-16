<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_membre_peut_se_connecter_puis_se_deconnecter(): void
    {
        $user = User::factory()->create(['email' => 'kofi@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'KOFI@example.com', 'password' => UserFactory::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
        $this->assertAuthenticatedAs($user, 'web');

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'kofi@example.com');

        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_un_mauvais_mot_de_passe_est_refuse_sans_preciser_lequel_des_deux_est_faux(): void
    {
        User::factory()->create(['email' => 'kofi@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'kofi@example.com', 'password' => 'mauvais'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Adresse e-mail ou mot de passe incorrect.');

        $this->postJson('/api/v1/auth/login', ['email' => 'inconnu@example.com', 'password' => 'mauvais'])
            ->assertJsonPath('errors.email.0', 'Adresse e-mail ou mot de passe incorrect.');
        $this->assertGuest('web');
    }

    public function test_les_tentatives_de_connexion_sont_limitees(): void
    {
        User::factory()->create(['email' => 'kofi@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'kofi@example.com', 'password' => 'mauvais'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'kofi@example.com', 'password' => UserFactory::PASSWORD])
            ->assertTooManyRequests();
    }

    public function test_un_compte_suspendu_ne_peut_pas_se_connecter(): void
    {
        User::factory()->suspended()->create(['email' => 'kofi@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'kofi@example.com', 'password' => UserFactory::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Ce compte est suspendu.');
        $this->assertGuest('web');
    }

    public function test_un_compte_suspendu_pendant_sa_session_est_deconnecte(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->getJson('/api/v1/me')->assertOk();

        $user->forceFill(['status' => User::STATUS_SUSPENDED])->save();

        $this->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_un_invite_recoit_401_sur_une_route_protegee(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->getJson('/api/v1/me/devices')->assertUnauthorized();
    }
}
