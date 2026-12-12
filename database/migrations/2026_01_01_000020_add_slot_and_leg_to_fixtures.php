<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->unsignedTinyInteger('slot')->nullable()->after('stage');   // lugar no diagrama: quartos 1-4, semi-finais 1-2, final 1
            $table->unsignedTinyInteger('leg')->nullable()->after('slot');     // rodada da semi-final (1 ou 2)
        });
    }

    public function down(): void
    {
        Schema::table('fixtures', function (Blueprint $table) {
            $table->dropColumn(['slot', 'leg']);
        });
    }
};
