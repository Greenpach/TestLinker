<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_demande_donne_la_meme_reponse_que_le_compte_existe_ou_non(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ama@example.com']);

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ama@example.com'])->assertOk()->json();
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'personne@example.com'])->assertOk()->json();

        $this->assertSame($known, $unknown);
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use ($user) {
            return str_starts_with($n->toMail($user)->actionUrl, 'http://localhost:5173/reset-password?token=');
        });
    }

    public function test_un_membre_peut_choisir_un_nouveau_mot_de_passe_avec_le_lien(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ama@example.com']);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ama@example.com']);

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'ama@example.com',
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
        ])->assertOk();

        $this->assertTrue(Hash::check('nouveau-mot-de-passe', $user->fresh()->password));
    }

    public function test_un_jeton_invalide_est_refuse(): void
    {
        $user = User::factory()->create(['email' => 'ama@example.com']);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'faux-jeton',
            'email' => 'ama@example.com',
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertFalse(Hash::check('nouveau-mot-de-passe', $user->fresh()->password));
    }
}
