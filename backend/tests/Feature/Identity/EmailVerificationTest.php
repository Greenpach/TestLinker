<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use App\Modules\Identity\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function signedPath(User $user, ?string $email = null): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addHour(),
            ['id' => $user->id, 'hash' => sha1($email ?? $user->email)],
            absolute: false,
        );
    }

    public function test_le_lien_signe_verifie_l_adresse(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'web')->postJson($this->signedPath($user))->assertOk();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_un_lien_sans_signature_valide_est_refuse(): void
    {
        $user = User::factory()->unverified()->create();
        $path = $this->signedPath($user).'x';

        $this->actingAs($user, 'web')->postJson($path)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_le_lien_d_un_autre_compte_est_refuse(): void
    {
        $owner = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();

        $this->actingAs($other, 'web')->postJson($this->signedPath($owner))->assertForbidden();
        $this->assertFalse($owner->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_le_membre_peut_redemander_l_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'web')->postJson('/api/v1/auth/email/verification-notification')->assertNoContent();

        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }
}
