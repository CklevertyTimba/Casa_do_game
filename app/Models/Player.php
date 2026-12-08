<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    use BelongsToHouse, SoftDeletes;

    protected $fillable = [
        'name', 'nickname', 'favorite_team', 'team_logo', 'photo', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_cpu'    => 'boolean',
        ];
    }

    /** Endereço público da foto (ou null se não tiver). */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo ? asset($this->photo) : null);
    }

    /** Endereço público do logo da equipa (ou null se não tiver). */
    protected function teamLogoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->team_logo ? asset($this->team_logo) : null);
    }

    public function homeFixtures(): HasMany
    {
        return $this->hasMany(Fixture::class, 'home_player_id');
    }

    public function awayFixtures(): HasMany
    {
        return $this->hasMany(Fixture::class, 'away_player_id');
    }

    /** Todos os jogos do jogador (casa + fora). */
    public function fixtures(): Builder
    {
        return Fixture::query()->where(function (Builder $q) {
            $q->where('home_player_id', $this->id)
              ->orWhere('away_player_id', $this->id);
        });
    }

    public function standings(): HasMany
    {
        return $this->hasMany(Standing::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Só jogadores humanos (sem o Computador). */
    public function scopeHumans(Builder $query): Builder
    {
        return $query->where('is_cpu', false);
    }
}
