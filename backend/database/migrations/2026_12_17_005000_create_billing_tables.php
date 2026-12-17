<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 6 : offres, abonnements et paiements (§4.4, §15).
 * Le Premium n'est activé qu'après confirmation du prestataire de paiement (jamais sur le seul retour du navigateur).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name_fr', 60);
            $table->string('name_en', 60);
            $table->unsignedSmallInteger('max_active_campaigns');
            // Avantages affichés sur la page des offres (codes traduits par la PWA).
            $table->json('features')->nullable();
            // Prix nuls pour l'offre gratuite. Montants entiers en XOF (multiples de 5 pour le prestataire).
            $table->decimal('price_monthly', 12, 2)->default(0);
            $table->decimal('price_yearly', 12, 2)->default(0);
            $table->char('currency', 3)->default('XOF');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Période prépayée : sans renouvellement automatique (mobile money). Repayer prolonge la période.
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->string('period', 10);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('renews')->default(false);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('expiry_reminded_at')->nullable();
            $table->string('provider', 30)->nullable();
            $table->string('provider_ref', 100)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status', 'ends_at']);
            $table->index(['status', 'ends_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('period', 10);
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('status', 20);
            $table->string('provider', 30);
            // Notre référence, transmise au prestataire (identifiant de transaction unique).
            $table->string('reference', 40)->unique();
            $table->string('provider_ref', 100)->nullable();
            $table->string('failure_reason', 100)->nullable();
            // Dernière réponse du prestataire (sans donnée de carte : le prestataire ne nous en transmet pas).
            $table->json('raw_event')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        $now = now();
        DB::table('plans')->insert([
            [
                'code' => 'free', 'name_fr' => 'Gratuit', 'name_en' => 'Free',
                'max_active_campaigns' => 2,
                'features' => json_encode(['unlimited_applications', 'catalog', 'messaging']),
                'price_monthly' => 0, 'price_yearly' => 0, 'currency' => 'XOF',
                'is_active' => true, 'sort' => 0, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                // Prix et quota provisoires, à valider (modifiables en base, écran d'administration au lot 7).
                'code' => 'premium', 'name_fr' => 'Premium', 'name_en' => 'Premium',
                'max_active_campaigns' => 10,
                'features' => json_encode(['unlimited_applications', 'catalog', 'messaging', 'more_campaigns', 'priority_support']),
                'price_monthly' => 3000, 'price_yearly' => 30000, 'currency' => 'XOF',
                'is_active' => true, 'sort' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
