<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Seeder;

/** Quelques campagnes publiées pour voir le catalogue en développement local. */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $dev = User::factory()->create(['email' => 'dev@testlinker.local']);
        $dev->profile->update(['username' => 'demo_dev']);

        $samples = [
            ['Budget Facile', 'finance', ['android'], 'Bêta fermée : suivi des dépenses', 'Testez la saisie des dépenses et la synchronisation hors ligne.', 12, ['amount' => 2000, 'currency' => 'XOF']],
            ['QuizAfrica', 'games', ['android', 'ios'], 'Nouvelle version 2.0', 'Nouveau mode multijoueur à tester sur différents téléphones.', 20, null],
            ['Livraison Express', 'food', ['web'], 'Test du parcours de commande', 'Passez une commande fictive et signalez tout blocage.', 8, ['amount' => 5, 'currency' => 'EUR']],
            ['Révise Ton Bac', 'education', ['android'], 'Recherche de 12 testeurs pour Google Play', 'Première publication : 14 jours de test fermé.', 12, null],
        ];

        foreach ($samples as $i => [$name, $cat, $platforms, $title, $desc, $capacity, $reward]) {
            $app = new Application([
                'name' => $name,
                'description' => "Application de démonstration « $name ».",
                'category_id' => Category::where('slug', $cat)->value('id'),
            ]);
            $app->owner()->associate($dev);
            $app->save();
            $app->syncPlatforms($platforms);

            $campaign = new Campaign([
                'title' => $title,
                'short_description' => $desc,
                'capacity' => $capacity,
                'duration_days' => 14,
                'reward_enabled' => $reward !== null,
                'reward_amount' => $reward['amount'] ?? null,
                'reward_currency' => $reward['currency'] ?? null,
                'reward_conditions' => $reward ? 'Avoir utilisé l\'application au moins 14 jours et envoyé un rapport.' : null,
                'reward_payment_method' => $reward ? 'Mobile Money' : null,
                'reward_payment_delay_days' => $reward ? 7 : null,
            ]);
            $campaign->application()->associate($app);
            $campaign->forceFill(['status' => 'published', 'published_at' => now()->subDays($i), 'compliance_accepted_at' => now()])->save();
            foreach ($platforms as $p) {
                $campaign->platforms()->create(['platform' => $p, 'options' => $p === 'ios' ? ['invite_mode' => 'public_link'] : null]);
            }
        }
    }
}
