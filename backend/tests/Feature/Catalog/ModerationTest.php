<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Catalog\Notifications\CampaignModerated;
use App\Modules\Identity\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->moderator = User::factory()->create();
        $this->moderator->roles()->attach(Role::where('name', Role::MODERATOR)->first());
    }

    public function test_un_membre_ordinaire_n_a_pas_acces_a_la_moderation(): void
    {
        $campaign = Campaign::factory()->status('pending_moderation')->create();
        $this->actingAs(User::factory()->create(), 'web');

        $this->getJson('/api/v1/moderation/campaigns')->assertForbidden();
        $this->postJson("/api/v1/moderation/campaigns/{$campaign->id}/approve")->assertForbidden();
        $this->assertSame('pending_moderation', $campaign->fresh()->status);
    }

    public function test_le_moderateur_voit_la_file_et_peut_lire_une_campagne_en_attente(): void
    {
        $campaign = Campaign::factory()->status('pending_moderation')->create();
        Campaign::factory()->published()->create();

        $this->actingAs($this->moderator, 'web')->getJson('/api/v1/moderation/campaigns')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $campaign->id);
        $this->getJson("/api/v1/campaigns/{$campaign->id}")->assertOk();
    }

    public function test_approuver_publie_la_campagne_et_previent_le_proprietaire(): void
    {
        Notification::fake();
        $campaign = Campaign::factory()->status('pending_moderation')->create();

        $this->actingAs($this->moderator, 'web')->postJson("/api/v1/moderation/campaigns/{$campaign->id}/approve")
            ->assertOk()->assertJsonPath('data.status', 'published');

        $this->assertNotNull($campaign->fresh()->published_at);
        Notification::assertSentTo($campaign->owner(), CampaignModerated::class, fn ($n) => $n->to === 'published');
        $this->assertDatabaseHas('status_histories', ['entity_id' => $campaign->id, 'to_status' => 'published', 'actor_id' => $this->moderator->id]);
    }

    public function test_demander_des_modifications_exige_un_motif_et_renvoie_en_brouillon(): void
    {
        Notification::fake();
        $campaign = Campaign::factory()->status('pending_moderation')->create();
        $this->actingAs($this->moderator, 'web');

        $this->postJson("/api/v1/moderation/campaigns/{$campaign->id}/request-changes")->assertUnprocessable()->assertJsonValidationErrors('reason');

        $this->postJson("/api/v1/moderation/campaigns/{$campaign->id}/request-changes", ['reason' => 'La récompense dépend d\'une note positive.'])
            ->assertOk()->assertJsonPath('data.status', 'draft');

        $this->assertSame('La récompense dépend d\'une note positive.', $campaign->fresh()->moderation_note);
        Notification::assertSentTo($campaign->owner(), CampaignModerated::class);
    }

    public function test_suspendre_retire_la_campagne_du_catalogue_puis_rétablir(): void
    {
        $campaign = Campaign::factory()->published()->create();
        $this->actingAs($this->moderator, 'web');

        $this->postJson("/api/v1/moderation/campaigns/{$campaign->id}/suspend", ['reason' => 'Lien suspect'])
            ->assertOk()->assertJsonPath('data.status', 'suspended');

        $this->asVisitor();
        $this->assertSame([], $this->getJson('/api/v1/campaigns')->json('data'));

        $this->asVisitor()->actingAs($this->moderator, 'web')->postJson("/api/v1/moderation/campaigns/{$campaign->id}/reinstate")
            ->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_on_ne_peut_pas_approuver_un_brouillon(): void
    {
        $campaign = Campaign::factory()->create();

        $this->actingAs($this->moderator, 'web')->postJson("/api/v1/moderation/campaigns/{$campaign->id}/approve")->assertUnprocessable();
        $this->assertSame('draft', $campaign->fresh()->status);
    }

    public function test_le_proprietaire_recoit_une_notification_interne(): void
    {
        $campaign = Campaign::factory()->status('pending_moderation')->create();
        $this->actingAs($this->moderator, 'web')->postJson("/api/v1/moderation/campaigns/{$campaign->id}/approve")->assertOk();

        $owner = $campaign->owner();
        $this->asVisitor()->actingAs($owner, 'web')->getJson('/api/v1/notifications')
            ->assertOk()->assertJsonPath('unread_count', 1)->assertJsonPath('data.0.data.kind', 'campaign.approved');

        $id = $owner->notifications()->first()->id;
        $this->asVisitor()->actingAs($this->moderator, 'web')->patchJson("/api/v1/notifications/{$id}/read")->assertNotFound();
        $this->asVisitor()->actingAs($owner, 'web')->patchJson("/api/v1/notifications/{$id}/read")->assertNoContent();
    }
}
