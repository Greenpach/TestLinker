<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Candidatures aux campagnes (§4.3, §6). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Adresse e-mail de test : chiffrée en base, partagée avec le seul développeur (§17.3).
            $table->text('testing_email');
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('consent_at');
            $table->string('status', 20);
            // Ordre d'arrivée, conservé à vie (liste d'attente chronologique, décision Q3).
            $table->unsignedInteger('queue_position');
            // Dernier motif (refus, annulation de sélection, retour sur un refus), visible du candidat.
            $table->text('status_reason')->nullable();
            $table->timestamp('applied_at');
            $table->timestamp('selected_at')->nullable();
            $table->timestamp('console_added_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();

            // Une seule candidature par membre et par campagne : bloque la double candidature.
            $table->unique(['campaign_id', 'user_id']);
            $table->unique(['campaign_id', 'queue_position']);
            $table->index(['campaign_id', 'status', 'queue_position']);
            $table->index(['user_id', 'applied_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_candidates');
    }
};
