<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 5 : récompenses déclaratives et litiges (§4.3), messagerie, blocage et signalements (§4.4).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Qui a mis fin à la participation : seul un abandon du testeur lui-même compte dans sa réputation (Q16).
        Schema::table('test_participations', function (Blueprint $table) {
            $table->boolean('abandoned_by_tester')->default(false)->after('abandoned_at');
        });

        // Récompense d'un testeur : la plateforme enregistre seulement les déclarations des deux parties.
        Schema::create('reward_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participation_id')->unique()->constrained('test_participations')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('status', 20);
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_declared_at')->nullable();
            // Référence ou commentaire du développeur sur le paiement (jamais de numéro de compte demandé).
            $table->string('payment_note', 500)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('contested_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('status_reason')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->morphs('disputable');
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            // L'autre partie (testeur ou développeur), qui peut répondre.
            $table->foreignId('respondent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->text('response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('status', 20);
            // Décision : in_favor_of_opener / in_favor_of_respondent (litige tranché), withdrawn (retiré par son auteur).
            $table->string('outcome', 30)->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // Messagerie (Q9) : une conversation par candidature, entre le développeur et ce candidat.
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_candidate_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->index('last_message_at');
        });

        Schema::create('conversation_user', function (Blueprint $table) {
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Dernier message lu par ce participant (un identifiant évite les ambiguïtés à la seconde près).
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->primary(['conversation_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
        });

        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['blocker_id', 'blocked_id']);
            $table->index('blocked_id');
        });

        // Signalements (§4.4). Le traitement par les modérateurs arrive au lot 7.
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->morphs('reportable');
            $table->string('reason', 30);
            $table->text('details')->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('blocks');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_user');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('reward_records');
        Schema::table('test_participations', function (Blueprint $table) {
            $table->dropColumn('abandoned_by_tester');
        });
    }
};
