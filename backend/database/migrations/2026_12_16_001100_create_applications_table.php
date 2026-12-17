<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fiche descriptive d'une application. Une application peut avoir plusieurs campagnes (§7.1). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->string('icon_path')->nullable();
            $table->text('description');
            $table->string('public_url', 2048)->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'created_at']);
            $table->index('name');
        });

        Schema::create('application_platforms', function (Blueprint $table) {
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 10); // android | ios | web
            $table->primary(['application_id', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_platforms');
        Schema::dropIfExists('applications');
    }
};
