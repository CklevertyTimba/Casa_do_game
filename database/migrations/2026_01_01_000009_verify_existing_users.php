<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A confirmação de email passa a ser obrigatória para gerir uma casa.
     * Quem já tinha conta antes desta regra fica confirmado, para não perder o acesso.
     */
    public function up(): void
    {
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Não há como saber quais já estavam confirmados antes; não faz nada.
    }
};
