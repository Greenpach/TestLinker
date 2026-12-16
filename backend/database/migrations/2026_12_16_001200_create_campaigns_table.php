<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Campagne de recrutement de testeurs (§7.3, §7.5). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('short_description', 280);
            $table->text('instructions')->nullable();
            $table->string('version_to_test', 50)->nullable();
            $table->unsignedSmallInteger('capacity');
            $table->unsignedSmallInteger('duration_days');
            $table->date('apply_deadline')->nullable();
            $table->json('target_devices')->nullable();
            $table->boolean('waitlist_enabled')->default(true);
            $table->unsignedTinyInteger('inactivity_reminder_days')->default(7);
            $table->string('status', 30)->default('draft');
            $table->text('moderation_note')->nullable(); // dernier motif de modération, visible du propriétaire
            $table->timestamp('compliance_accepted_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // Récompense individuelle par testeur, payée HORS plateforme (§7.4).
            $table->boolean('reward_enabled')->default(false);
            $table->decimal('reward_amount', 12, 2)->nullable();
            $table->char('reward_currency', 3)->nullable();
            $table->text('reward_conditions')->nullable();
            $table->string('reward_payment_method', 120)->nullable();
            $table->unsignedSmallInteger('reward_payment_delay_days')->nullable();

            // Compteurs distincts, jamais fusionnés (§11). Mis à jour par les lots 3 et 4.
            $table->unsignedInteger('applications_count')->default(0);
            $table->unsignedInteger('waitlisted_count')->default(0);
            $table->unsignedInteger('selected_count')->default(0);
            $table->unsignedInteger('console_added_count')->default(0);
            $table->unsignedInteger('link_sent_count')->default(0);
            $table->unsignedInteger('started_count')->default(0);
            $table->unsignedInteger('completed_count')->default(0);

            $table->timestamps();
            $table->index(['status', 'published_at']);
            $table->index(['application_id', 'status']);
        });

        Schema::create('campaign_platforms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 10); // android | ios | web
            // Options publiques propres à la plateforme (mode d'invitation TestFlight, navigateurs…).
            $table->json('options')->nullable();
            // Identifiants de démonstration Web : chiffrés, jamais publics (§17.3).
            $table->text('demo_credentials')->nullable();
            $table->unique(['campaign_id', 'platform']);
            $table->index('platform');
        });

        // Pays ciblés. Aucune ligne = campagne ouverte à tous les pays.
        Schema::create('campaign_countries', function (Blueprint $table) {
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->char('country_code', 2);
            $table->primary(['campaign_id', 'country_code']);
            $table->index('country_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_countries');
        Schema::dropIfExists('campaign_platforms');
        Schema::dropIfExists('campaigns');
    }
};
