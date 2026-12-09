<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pending_email')->nullable()->after('email');   // novo email à espera de confirmação
        });

        // Todos os emails passam a minúsculas e sem espaços. Se isso criasse duplicados, pára sem mexer em nada.
        $dups = DB::table('users')->selectRaw('LOWER(TRIM(email)) as e, COUNT(*) as c')->groupBy('e')->having('c', '>', 1)->pluck('e');

        if ($dups->isNotEmpty()) {
            throw new RuntimeException('Emails duplicados (maiúsculas/espaços): ' . $dups->implode(', ') . '. Resolve-os e volta a correr a migration.');
        }

        DB::table('users')->update(['email' => DB::raw('LOWER(TRIM(email))')]);

        if (Schema::hasTable('invitations')) {
            DB::table('invitations')->update(['email' => DB::raw('LOWER(TRIM(email))')]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pending_email');
        });
    }
};
