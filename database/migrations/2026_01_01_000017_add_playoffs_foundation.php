<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seasons', function (Blueprint $table) {
            $table->boolean('playoffs_enabled')->default(false)->after('is_active');   // mata-mata no fim da temporada
            $table->string('prize', 120)->nullable()->after('playoffs_enabled');        // prémio da final (opcional)
            $table->timestamp('regular_ended_at')->nullable()->after('prize');          // fase regular terminada (tabela fechada)
        });

        Schema::table('fixtures', function (Blueprint $table) {
            $table->string('stage', 20)->default('regular')->after('round');           // regular | (mais tarde) rodada 1, meia-final, final
            $table->index(['season_id', 'stage']);
        });

        // Jogadores reservados para o mata-mata quando a fase regular termina.
        Schema::create('season_qualifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('role', 12);   // final = 1.º lugar | knockout = 2.º ao 5.º
            $table->timestamps();

            $table->unique(['season_id', 'player_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('season_qualifiers');

        Schema::table('fixtures', function (Blueprint $table) {
            $table->dropIndex(['season_id', 'stage']);
            $table->dropColumn('stage');
        });

        Schema::table('seasons', function (Blueprint $table) {
            $table->dropColumn(['playoffs_enabled', 'prize', 'regular_ended_at']);
        });
    }
};
