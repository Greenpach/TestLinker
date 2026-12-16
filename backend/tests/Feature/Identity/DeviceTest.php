<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use App\Modules\Identity\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_membre_gere_ses_appareils(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $id = $this->postJson('/api/v1/me/devices', ['kind' => 'ios', 'model' => 'iPhone 15', 'os_name' => 'iOS', 'os_version' => '18.2', 'browser' => ''])
            ->assertCreated()
            ->assertJsonPath('data.browser', null)
            ->json('data.id');

        $this->getJson('/api/v1/me/devices')->assertOk()->assertJsonCount(1, 'data');

        $this->putJson("/api/v1/me/devices/{$id}", ['kind' => 'ios', 'model' => 'iPhone 16'])
            ->assertOk()->assertJsonPath('data.model', 'iPhone 16');

        $this->deleteJson("/api/v1/me/devices/{$id}")->assertNoContent();
        $this->assertDatabaseCount('devices', 0);
    }

    public function test_un_type_d_appareil_inconnu_est_refuse(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->postJson('/api/v1/me/devices', ['kind' => 'console'])
            ->assertUnprocessable()->assertJsonValidationErrors('kind');
    }

    /** Protection IDOR (§21) : changer l'identifiant dans l'URL ne donne pas accès aux appareils d'autrui. */
    public function test_un_membre_ne_peut_ni_voir_ni_modifier_ni_supprimer_l_appareil_d_un_autre(): void
    {
        $owner = User::factory()->create();
        $device = Device::factory()->for($owner)->create(['model' => 'Pixel 8']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder, 'web');
        $this->getJson('/api/v1/me/devices')->assertOk()->assertJsonCount(0, 'data');
        $this->putJson("/api/v1/me/devices/{$device->id}", ['kind' => 'android', 'model' => 'Piraté'])->assertNotFound();
        $this->deleteJson("/api/v1/me/devices/{$device->id}")->assertNotFound();

        $this->assertSame('Pixel 8', $device->fresh()->model);
    }
}
