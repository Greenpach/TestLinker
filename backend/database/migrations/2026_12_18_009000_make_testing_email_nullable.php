<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 9 : l'e-mail de test peut être absent pour une campagne uniquement Web
 * dont le développeur l'a rendu facultatif (cahier des charges §8.1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_candidates', function (Blueprint $table) {
            $table->text('testing_email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_candidates', function (Blueprint $table) {
            $table->text('testing_email')->nullable(false)->change();
        });
    }
};
