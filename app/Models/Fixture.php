<?php

namespace App\Models;

use App\Support\CurrentHouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Representa um jogo entre dois jogadores.
 * (Chama-se Fixture porque "Match" é palavra reservada no PHP 8+.)
 */
class Fixture extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('house', function (Builder $builder) {
            if ($houseId = CurrentHouse::id()) {
                $builder->whereIn('fixtures.season_id', function ($query) use ($houseId) {
                    $query->select('id')->from('seasons')->where('house_id', $houseId);
                });
            }
        });
    }

    public const STAGE_REGULAR = 'regular';
    public const STAGE_R1      = 'r1';
    public const STAGE_SEMI    = 'semi';
    public const STAGE_FINAL   = 'final';

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PLAYED    = 'played';

    protected $fillable = [
        'season_id', 'home_player_id', 'away_player_id', 'round',
        'home_score', 'away_score', 'status', 'played_at', 'stage', 'home_pens', 'away_pens', 'slot', 'leg',
    ];

    protected function casts(): array
    {
        return [
            'played_at'  => 'datetime',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'home_pens'  => 'integer',
            'away_pens'  => 'integer',
            'slot'       => 'integer',
            'leg'        => 'integer',
        ];
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function homePlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'home_player_id')->withTrashed();
    }

    public function awayPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'away_player_id')->withTrashed();
    }

    public function isPlayed(): bool
    {
        return $this->status === self::STATUS_PLAYED;
    }

    public function scopePlayed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PLAYED);
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }

    public function scopeRegular(Builder $query): Builder
    {
        return $query->where('stage', self::STAGE_REGULAR);
    }

    public function isKnockout(): bool
    {
        return $this->stage !== self::STAGE_REGULAR;
    }

    public static function stageLabelFor(string $stage): string
    {
        return match ($stage) {
            self::STAGE_R1    => 'Quartos de final',
            self::STAGE_SEMI  => 'Semi-final',
            self::STAGE_FINAL => 'Final',
            default           => 'Fase regular',
        };
    }

    public function stageLabel(): string
    {
        $label = self::stageLabelFor((string) $this->stage);

        return ($this->stage === self::STAGE_SEMI && $this->leg) ? "{$label} · Rodada {$this->leg}" : $label;
    }

    /** Vencedor do jogo (nos pénaltis, se empatou). null se ainda não foi jogado ou não há vencedor. */
    public function winnerId(): ?int
    {
        if (! $this->isPlayed() || $this->home_score === null || $this->away_score === null) {
            return null;
        }

        if ($this->home_score !== $this->away_score) {
            return (int) ($this->home_score > $this->away_score ? $this->home_player_id : $this->away_player_id);
        }

        if ($this->home_pens === null || $this->away_pens === null || $this->home_pens === $this->away_pens) {
            return null;
        }

        return (int) ($this->home_pens > $this->away_pens ? $this->home_player_id : $this->away_player_id);
    }
}
