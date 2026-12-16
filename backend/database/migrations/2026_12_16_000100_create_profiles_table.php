<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // Pseudonyme public. L'unicité est insensible à la casse (comparaison sur username_normalized).
            $table->string('username', 30);
            $table->string('username_normalized', 30)->unique();
            $table->string('avatar_path')->nullable();
            $table->text('bio')->nullable();
            $table->boolean('show_country')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
