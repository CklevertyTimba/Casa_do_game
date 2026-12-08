<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->boolean('is_cpu')->default(false)->after('is_active');   // o jogador "Computador"
            $table->softDeletes();                                           // apagar sem perder o histórico
        });

        // Todas as casas que já existem passam a ter o jogador "Computador".
        foreach (DB::table('houses')->pluck('id') as $houseId) {
            $hasCpu = DB::table('players')->where('house_id', $houseId)->where('is_cpu', true)->exists();

            if ($hasCpu) {
                continue;
            }

            $nameTaken = DB::table('players')->where('house_id', $houseId)->where('name', 'Computador')->exists();

            DB::table('players')->insert([
                'house_id'   => $houseId,
                'name'       => $nameTaken ? 'Computador (CPU)' : 'Computador',
                'is_active'  => true,
                'is_cpu'     => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('is_cpu');
        });
    }
};
