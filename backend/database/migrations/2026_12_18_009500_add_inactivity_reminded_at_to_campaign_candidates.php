<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 9 : rappel au développeur quand un testeur n'a pas commencé (décision Q5, §8.3). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_candidates', function (Blueprint $table) {
            $table->timestamp('inactivity_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_candidates', function (Blueprint $table) {
            $table->dropColumn('inactivity_reminded_at');
        });
    }
};
