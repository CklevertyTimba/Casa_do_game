<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "super_lock" vale 1 para o administrador da plataforma e NULL para todos os outros.
     * Como o índice é único (e a base de dados aceita vários NULL), é impossível haver
     * dois administradores, mesmo que dois pedidos cheguem exactamente ao mesmo tempo.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('super_lock')->nullable()->unique()->after('is_super');
        });

        // Se já havia mais do que um administrador, fica o mais antigo.
        $ids = DB::table('users')->where('is_super', true)->orderBy('id')->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('users')->where('id', $ids->first())->update(['super_lock' => 1]);
            DB::table('users')->whereIn('id', $ids->slice(1)->values()->all())->update(['is_super' => false]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['super_lock']);
            $table->dropColumn('super_lock');
        });
    }
};
