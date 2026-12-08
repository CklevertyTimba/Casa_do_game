<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A opção "jogos contra o Computador contam?" deixou de existir: contam sempre.
     * Só apaga a coluna se ela tiver sido criada pela versão anterior da migration 12.
     */
    public function up(): void
    {
        if (Schema::hasColumn('houses', 'cpu_counts')) {
            Schema::table('houses', function (Blueprint $table) {
                $table->dropColumn('cpu_counts');
            });
        }
    }

    public function down(): void
    {
        // Nada a repor: a coluna já não é usada.
    }
};
