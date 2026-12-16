<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_membre_modifie_son_profil(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->putJson('/api/v1/me/profile', [
            'username' => 'Nouveau_Pseudo',
            'bio' => 'Développeuse Flutter à Abidjan.',
            'country_code' => 'SN',
            'show_country' => false,
            'locale' => 'en',
        ])->assertOk()
            ->assertJsonPath('data.username', 'Nouveau_Pseudo')
            ->assertJsonPath('data.country_code', 'SN')
            ->assertJsonPath('data.show_country', false)
            ->assertJsonPath('data.locale', 'en');
    }

    public function test_le_membre_peut_garder_son_propre_pseudonyme(): void
    {
        $user = User::factory()->create();
        $user->profile->update(['username' => 'Kwame']);

        $this->actingAs($user, 'web')->putJson('/api/v1/me/profile', ['username' => 'kwame'])->assertOk();
    }

    public function test_le_profil_public_ne_montre_jamais_l_adresse_email(): void
    {
        $user = User::factory()->create(['email' => 'secret@example.com', 'country_code' => 'CI']);
        $user->profile->update(['username' => 'Kwame', 'bio' => 'Testeur Android']);

        $response = $this->getJson('/api/v1/profiles/kwame')->assertOk()
            ->assertJsonPath('data.username', 'Kwame')
            ->assertJsonPath('data.country_code', 'CI');

        $this->assertStringNotContainsString('secret@example.com', $response->getContent());
        $response->assertJsonMissingPath('data.email');
        $response->assertJsonMissingPath('data.id');
    }

    public function test_le_pays_est_masque_si_le_membre_le_demande(): void
    {
        $user = User::factory()->create();
        $user->profile->update(['username' => 'Kwame', 'show_country' => false]);

        $this->getJson('/api/v1/profiles/Kwame')->assertOk()->assertJsonPath('data.country_code', null);
    }

    public function test_un_profil_inexistant_ou_banni_renvoie_404(): void
    {
        $this->getJson('/api/v1/profiles/inconnu')->assertNotFound();

        $banned = User::factory()->banned()->create();
        $banned->profile->update(['username' => 'banni']);
        $this->getJson('/api/v1/profiles/banni')->assertNotFound();
    }

    public function test_changer_de_mot_de_passe_exige_l_ancien(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->putJson('/api/v1/me/password', [
            'current_password' => 'mauvais',
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->putJson('/api/v1/me/password', [
            'current_password' => UserFactory::PASSWORD,
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('nouveau-mot-de-passe', $user->fresh()->password));
    }

    public function test_le_membre_peut_supprimer_son_compte(): void
    {
        $user = User::factory()->create();
        $user->devices()->create(['kind' => 'android']);

        $this->actingAs($user, 'web')->deleteJson('/api/v1/me', ['password' => 'mauvais'])->assertUnprocessable();
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $this->deleteJson('/api/v1/me', ['password' => UserFactory::PASSWORD])->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('profiles', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('devices', ['user_id' => $user->id]);
        $this->assertGuest('web');
    }
}
