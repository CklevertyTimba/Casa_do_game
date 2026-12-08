<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->boolean('is_listed')->default(false)->after('slug');            // aparece na lista pública?
            $table->timestamp('suspended_at')->nullable()->after('is_listed');       // casa suspensa
            $table->foreignId('owner_id')->nullable()->after('suspended_at')
                ->constrained('users')->nullOnDelete();                              // dono da casa
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super')->default(false)->after('house_id');          // administrador da plataforma
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('house_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('token_hash', 64)->unique();                              // só guardamos o "hash" do link
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['house_id', 'email']);
        });

        // As casas que já existem mantêm o comportamento de antes (aparecem na lista pública)
        // e o dono passa a ser o utilizador mais antigo de cada casa.
        DB::table('houses')->update(['is_listed' => true]);

        foreach (DB::table('houses')->pluck('id') as $houseId) {
            $ownerId = DB::table('users')->where('house_id', $houseId)->min('id');

            if ($ownerId) {
                DB::table('houses')->where('id', $houseId)->update(['owner_id' => $ownerId]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_super');
        });

        Schema::table('houses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['is_listed', 'suspended_at']);
        });
    }
};
