<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixtures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained()->cascadeOnDelete();
            $table->foreignId('home_player_id')->constrained('players')->cascadeOnDelete();
            $table->foreignId('away_player_id')->constrained('players')->cascadeOnDelete();

            $table->unsignedSmallInteger('round')->nullable();
            $table->unsignedTinyInteger('home_score')->nullable();
            $table->unsignedTinyInteger('away_score')->nullable();
            $table->string('status')->default('scheduled'); // scheduled | played
            $table->dateTime('played_at')->nullable();

            $table->timestamps();

            $table->index(['season_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixtures');
    }
};
