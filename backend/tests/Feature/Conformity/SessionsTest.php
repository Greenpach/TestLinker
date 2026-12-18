<?php

namespace Tests\Feature\Conformity;

use App\Models\User;
use App\Modules\Identity\Http\Controllers\SessionController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Lot 9 : voir ses sessions ouvertes et les fermer (§5.1). */
class SessionsTest extends TestCase
{
    use RefreshDatabase;

    private function openSession(string $id, User $user, string $agent): void
    {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $user->id, 'ip_address' => '203.0.113.7',
            'user_agent' => $agent, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);
    }

    public function test_le_membre_voit_et_ferme_ses_autres_sessions(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->openSession('telephone', $me, 'Mozilla/5.0 (Linux; Android 14) Chrome/131.0 Mobile');
        $this->openSession('portable', $me, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) Version/17.0 Safari/605.1');
        $this->openSession('autre', $other, 'Firefox/130');

        $this->actingAs($me, 'web');
        $list = $this->getJson('/api/v1/me/sessions')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonFragment(['device' => ['browser' => 'Chrome', 'os' => 'Android']]);
        // L'identifiant réel de la session n'est jamais exposé.
        $this->assertStringNotContainsString('telephone', $list->getContent());

        // Impossible de fermer la session d'un autre membre.
        $this->deleteJson('/api/v1/me/sessions/'.SessionController::key('autre'))->assertNotFound();
        $this->assertDatabaseHas('sessions', ['id' => 'autre']);

        $this->deleteJson('/api/v1/me/sessions/'.SessionController::key('telephone'))->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => 'telephone']);

        $this->deleteJson('/api/v1/me/sessions')->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => 'portable']);
        $this->assertDatabaseHas('sessions', ['id' => 'autre']);
    }
}
