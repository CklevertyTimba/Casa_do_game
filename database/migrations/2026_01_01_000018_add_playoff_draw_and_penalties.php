<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seasons', function (Blueprint $table) {
            $table->timestamp('playoffs_drawn_at')->nullable()->after('regular_ended_at');   // mata-mata sorteado
            $table->json('playoff_draw')->nullable()->after('playoffs_drawn_at');            // registo dos sorteios
        });

        Schema::table('fixtures', function (Blueprint $table) {
            $table->unsignedTinyInteger('home_pens')->nullable()->after('away_score');       // pénaltis (só mata-mata)
            $table->unsignedTinyInteger('away_pens')->nullable()->after('home_pens');
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->dropColumn(['home_pens', 'away_pens']);
        });

        Schema::table('seasons', function (Blueprint $table) {
            $table->dropColumn(['playoffs_drawn_at', 'playoff_draw']);
        });
    }
};
