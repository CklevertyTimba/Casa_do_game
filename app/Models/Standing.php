<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Standing extends Model
{
    protected $fillable = [
        'season_id', 'player_id', 'played', 'wins', 'draws', 'losses',
        'goals_for', 'goals_against', 'points',
        // "fotografia" do jogador, preenchida ao encerrar a temporada
        'player_name', 'player_nickname', 'team_name', 'team_logo', 'player_photo',
    ];

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class)->withTrashed();
    }

    /** Diferença de golos (calculada, não guardada na BD). */
    protected function goalDifference(): Attribute
    {
        return Attribute::get(fn () => $this->goals_for - $this->goals_against);
    }

    /** Verdadeiro numa temporada encerrada: os dados vêm da fotografia, não do jogador actual. */
    public function isArchived(): bool
    {
        return $this->player_name !== null;
    }

    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => $this->isArchived() ? $this->player_name : $this->player->name);
    }

    protected function displayNickname(): Attribute
    {
        return Attribute::get(fn () => $this->isArchived() ? $this->player_nickname : $this->player->nickname);
    }

    protected function displayTeam(): Attribute
    {
        return Attribute::get(fn () => $this->isArchived() ? $this->team_name : $this->player->favorite_team);
    }

    protected function displayPhotoUrl(): Attribute
    {
        return Attribute::get(function () {
            $path = $this->isArchived() ? $this->player_photo : $this->player->photo;

            return $path ? asset($path) : null;
        });
    }

    protected function displayTeamLogoUrl(): Attribute
    {
        return Attribute::get(function () {
            $path = $this->isArchived() ? $this->team_logo : $this->player->team_logo;

            return $path ? asset($path) : null;
        });
    }
}
