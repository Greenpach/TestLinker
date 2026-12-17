<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Liens de test, participations et rapports (§4.3, §6.4, §6.5), et journal des accès aux données sensibles. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_candidate_id')->constrained()->cascadeOnDelete();
            // Lien privé et instructions : chiffrés en base, jamais dans les journaux ni les e-mails.
            $table->text('test_url');
            $table->text('instructions')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at');
            // Première ouverture de la page du lien par le testeur (ne prouve pas l'installation).
            $table->timestamp('viewed_at')->nullable();
            // Un lien renvoyé remplace le précédent, qui reste dans l'historique.
            $table->timestamp('superseded_at')->nullable();
            $table->timestamps();
            $table->index(['campaign_candidate_id', 'superseded_at']);
        });

        Schema::create('test_participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_candidate_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->timestamp('abandoned_at')->nullable();
            // Motif de contestation ou d'abandon, visible des deux parties.
            $table->text('status_reason')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('test_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participation_id')->constrained('test_participations')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('features_tested', 500)->nullable();
            $table->text('description');
            $table->text('steps')->nullable();
            $table->text('expected')->nullable();
            $table->text('actual')->nullable();
            $table->text('suggestions')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->text('developer_reply')->nullable();
            $table->timestamps();
            $table->index(['participation_id', 'created_at']);
        });

        // Qui a consulté une donnée sensible (e-mail de test…), quand et d'où (§6.4). Lignes jamais modifiées.
        Schema::create('sensitive_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->string('subject_type', 100);
            $table->unsignedBigInteger('subject_id');
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at');
            $table->index(['subject_type', 'subject_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensitive_accesses');
        Schema::dropIfExists('test_reports');
        Schema::dropIfExists('test_participations');
        Schema::dropIfExists('test_invitations');
    }
};
