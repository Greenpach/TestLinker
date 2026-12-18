<?php

namespace Tests\Feature\Conformity;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Category;
use App\Modules\Identity\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lot 9 : catégories, paramètres et pages légales (§4.5, §17.4, §20). */
class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach(Role::where('name', Role::ADMIN)->value('id'));
    }

    public function test_l_administrateur_gere_les_categories(): void
    {
        $this->actingAs($this->admin, 'web');
        $id = $this->postJson('/api/v1/admin/categories', ['slug' => 'sante', 'name_fr' => 'Santé', 'name_en' => 'Health'])
            ->assertCreated()->json('data.id');
        $this->putJson("/api/v1/admin/categories/$id", ['slug' => 'sante', 'name_fr' => 'Santé et bien-être', 'name_en' => 'Health', 'sort' => 3])
            ->assertOk()->assertJsonPath('data.name_fr', 'Santé et bien-être');
        $this->postJson('/api/v1/admin/categories', ['slug' => 'Pas Valide', 'name_fr' => 'X', 'name_en' => 'X'])
            ->assertUnprocessable()->assertJsonValidationErrors('slug');

        // Une catégorie utilisée ne peut pas être supprimée.
        Application::factory()->create(['category_id' => $id]);
        $this->deleteJson("/api/v1/admin/categories/$id")->assertUnprocessable();
        $free = Category::create(['slug' => 'libre', 'name_fr' => 'Libre', 'name_en' => 'Free']);
        $this->deleteJson("/api/v1/admin/categories/{$free->id}")->assertNoContent();

        $this->getJson('/api/v1/admin/audit-logs')->assertOk()->assertJsonFragment(['action' => 'category.created']);
    }

    public function test_un_moderateur_ne_gere_ni_categories_ni_parametres(): void
    {
        $moderator = User::factory()->create();
        $moderator->roles()->attach(Role::where('name', Role::MODERATOR)->value('id'));

        $this->actingAs($moderator, 'web');
        $this->getJson('/api/v1/admin/categories')->assertForbidden();
        $this->getJson('/api/v1/admin/settings')->assertForbidden();
    }

    public function test_fermer_les_inscriptions(): void
    {
        $this->actingAs($this->admin, 'web')->putJson('/api/v1/admin/settings', ['registrations_open' => false])
            ->assertOk()->assertJsonPath('data.registrations_open', false);

        $this->asVisitor()->postJson('/api/v1/auth/register', [
            'username' => 'nouveau', 'email' => 'nouveau@example.com', 'password' => 'Mot-de-passe-123!', 'password_confirmation' => 'Mot-de-passe-123!',
            'country_code' => 'CI', 'accept_terms' => true, 'accept_privacy' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_pages_legales_provisoires_puis_definitives(): void
    {
        $this->getJson('/api/v1/legal/terms')->assertOk()
            ->assertJsonPath('data.provisional', true)
            ->assertJsonPath('data.contact_email', null);
        $this->getJson('/api/v1/legal/autre')->assertNotFound();

        $this->actingAs($this->admin, 'web')->putJson('/api/v1/admin/settings', [
            'privacy_fr' => 'Politique définitive.',
            'contact_email' => 'contact@example.com',
        ])->assertOk();

        $this->asVisitor()->getJson('/api/v1/legal/privacy')->assertOk()
            ->assertJsonPath('data.provisional', false)
            ->assertJsonPath('data.text', 'Politique définitive.')
            ->assertJsonPath('data.contact_email', 'contact@example.com');
        // L'anglais garde le texte provisoire tant qu'il n'est pas saisi.
        $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/legal/privacy')->assertJsonPath('data.provisional', true);
    }
}
