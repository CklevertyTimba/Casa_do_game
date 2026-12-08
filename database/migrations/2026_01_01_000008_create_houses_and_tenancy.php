<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('houses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::table('players', function (Blueprint $table) {
            $table->foreignId('house_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::table('seasons', function (Blueprint $table) {
            $table->foreignId('house_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('house_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        $this->adoptExistingData();
    }

    public function down(): void
    {
        foreach (['users', 'seasons', 'players'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('house_id');
            });
        }

        Schema::dropIfExists('houses');
    }

    /**
     * Os dados que já existem passam a pertencer a uma casa por defeito,
     * para nada se perder nem ficar sem dono.
     */
    private function adoptExistingData(): void
    {
        $hasData = DB::table('players')->exists()
            || DB::table('seasons')->exists()
            || DB::table('users')->exists();

        if (! $hasData) {
            return;
        }

        $id = DB::table('houses')->insertGetId([
            'name'       => 'Casa do Game',
            'slug'       => 'casa-do-game',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('players')->whereNull('house_id')->update(['house_id' => $id]);
        DB::table('seasons')->whereNull('house_id')->update(['house_id' => $id]);
        DB::table('users')->whereNull('house_id')->update(['house_id' => $id]);

        // Os ícones personalizados que já existiam passam para a pasta desta casa.
        foreach (['ball', 'tv', 'trophy', 'attack', 'defense', 'bigwin', 'flag', 'lock'] as $slot) {
            foreach (['svg', 'png', 'webp', 'jpg', 'jpeg'] as $ext) {
                $file = public_path("icons/{$slot}.{$ext}");

                if (is_file($file)) {
                    File::ensureDirectoryExists(public_path("icons/h{$id}"));
                    File::move($file, public_path("icons/h{$id}/{$slot}.{$ext}"));
                }
            }
        }
    }
};
