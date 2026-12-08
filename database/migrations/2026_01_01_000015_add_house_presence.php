<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable()->after('suspended_at');        // qualquer actividade
            $table->timestamp('last_admin_seen_at')->nullable()->after('last_seen_at');  // um administrador a usar a casa
            $table->timestamp('last_tv_seen_at')->nullable()->after('last_admin_seen_at'); // uma TV aberta
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn(['last_seen_at', 'last_admin_seen_at', 'last_tv_seen_at']);
        });
    }
};
