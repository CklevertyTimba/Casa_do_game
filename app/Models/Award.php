<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Award extends Model
{
    public const CHAMPION     = 'champion';
    public const BEST_ATTACK  = 'best_attack';
    public const BEST_DEFENSE = 'best_defense';
    public const REGULAR_LEADER = 'regular_leader';

    protected $fillable = ['season_id', 'player_id', 'type', 'description'];

    public static function labels(): array
    {
        return [
            self::CHAMPION     => 'Campeão',
            self::BEST_ATTACK  => 'Melhor ataque',
            self::BEST_DEFENSE => 'Melhor defesa',
            self::REGULAR_LEADER => 'Líder da fase regular',
        ];
    }

    /** Ícone de cada prémio: [nome do slot em App\Support\Icons, emoji de reserva]. */
    public static function icons(): array
    {
        return [
            self::CHAMPION     => ['trophy',  '🏆'],
            self::BEST_ATTACK  => ['attack',  '⚔️'],
            self::BEST_DEFENSE => ['defense', '🛡️'],
            self::REGULAR_LEADER => ['trophy', '🥇'],
        ];
    }

    protected function label(): Attribute
    {
        return Attribute::get(fn () => self::labels()[$this->type] ?? $this->type);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class)->withTrashed();
    }
}
