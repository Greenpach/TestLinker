<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Administration (lot 7) : journal des actions d'administration, sanctions des membres,
 * et décision écrite sur les signalements.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Journal immuable : qui a fait quoi, sur quoi, depuis quelle IP. Jamais de donnée privée dans payload.
        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->nullableMorphs('target');
            $table->json('payload')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['action', 'created_at']);
            $table->index('created_at');
        });

        // Suspension (avec date de fin facultative) ou bannissement d'un membre.
        Schema::create('sanctions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->text('reason');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('lifted_at')->nullable();
            $table->foreignId('lifted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('lift_reason')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'lifted_at']);
            $table->index(['lifted_at', 'ends_at']);
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->text('resolution')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('resolution');
        });
        Schema::dropIfExists('sanctions');
        Schema::dropIfExists('admin_logs');
    }
};
