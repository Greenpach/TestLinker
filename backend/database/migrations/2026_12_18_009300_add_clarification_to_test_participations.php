<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 9 : le développeur peut demander des précisions sur une participation (§10.4). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('test_participations', function (Blueprint $table) {
            $table->timestamp('clarification_requested_at')->nullable();
            $table->text('clarification_request')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('test_participations', function (Blueprint $table) {
            $table->dropColumn(['clarification_requested_at', 'clarification_request']);
        });
    }
};
