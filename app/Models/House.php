<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class House extends Model
{
    // "owner_id" e "suspended_at" não são "fillable": só se alteram de propósito.
    protected $fillable = ['name', 'slug', 'is_listed', 'whatsapp_url'];

    /** Sempre que uma casa nasce, ganha o jogador "Computador". */
    protected static function booted(): void
    {
        static::created(fn (House $house) => $house->ensureCpuPlayer());
    }

    protected function casts(): array
    {
        return [
            'is_listed'    => 'boolean',
            'suspended_at' => 'datetime',
            'last_seen_at'       => 'datetime',
            'last_admin_seen_at' => 'datetime',
            'last_tv_seen_at'    => 'datetime',
        ];
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** Id do dono; se a casa ainda não tiver dono definido, é o utilizador mais antigo. */
    public function ownerUserId(): ?int
    {
        return $this->owner_id ?? User::where('house_id', $this->id)->min('id');
    }

    /**
     * Garante que a casa tem o jogador "Computador" (um só). Se faltar, cria-o.
     * Não é um jogador normal: nunca aparece na classificação nem pode ser apagado.
     */
    public function ensureCpuPlayer(): Player
    {
        $cpu = Player::withoutGlobalScopes()
            ->where('house_id', $this->id)
            ->where('is_cpu', true)
            ->first();

        if ($cpu) {
            if ($cpu->trashed()) {
                $cpu->restore();
            }

            return $cpu;
        }

        $nameTaken = Player::withoutGlobalScopes()
            ->where('house_id', $this->id)
            ->where('name', 'Computador')
            ->exists();

        $player = new Player([
            'name'      => $nameTaken ? 'Computador (CPU)' : 'Computador',
            'is_active' => true,
        ]);
        $player->house_id = $this->id;   // não é "fillable": atribuído de propósito
        $player->is_cpu   = true;
        $player->save();

        return $player;
    }

    /** Gera um endereço único a partir do nome (casa-do-joao, casa-do-joao-2, ...). */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 60, '') ?: 'casa';
        $slug = $base;
        $i    = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
