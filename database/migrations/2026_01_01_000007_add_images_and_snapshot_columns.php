<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->string('team_logo')->nullable()->after('favorite_team');
        });

        // "Fotografia" do jogador no momento em que a época é encerrada
        Schema::table('standings', function (Blueprint $table) {
            $table->string('player_name')->nullable();
            $table->string('player_nickname')->nullable();
            $table->string('team_name')->nullable();
            $table->string('team_logo')->nullable();
            $table->string('player_photo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropColumn('team_logo');
        });

        Schema::table('standings', function (Blueprint $table) {
            $table->dropColumn(['player_name', 'player_nickname', 'team_name', 'team_logo', 'player_photo']);
        });
    }
};
