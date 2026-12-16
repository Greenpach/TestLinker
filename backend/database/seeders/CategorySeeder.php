<?php

namespace Database\Seeders;

use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Seeder;

/** Catégories initiales. L'administration pourra les gérer au lot 7. Idempotent. */
class CategorySeeder extends Seeder
{
    public const CATEGORIES = [
        ['games', 'Jeux', 'Games'],
        ['productivity', 'Productivité', 'Productivity'],
        ['education', 'Éducation', 'Education'],
        ['finance', 'Finance', 'Finance'],
        ['health', 'Santé et bien-être', 'Health & fitness'],
        ['social', 'Social et communication', 'Social & communication'],
        ['shopping', 'Commerce', 'Shopping'],
        ['tools', 'Outils', 'Tools'],
        ['entertainment', 'Divertissement', 'Entertainment'],
        ['travel', 'Voyage et transport', 'Travel & transport'],
        ['food', 'Cuisine et livraison', 'Food & delivery'],
        ['other', 'Autre', 'Other'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $i => [$slug, $fr, $en]) {
            Category::updateOrCreate(['slug' => $slug], ['name_fr' => $fr, 'name_en' => $en, 'sort' => $i]);
        }
    }
}
