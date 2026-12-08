<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Season extends Model
{
    use BelongsToHouse;

    protected $fillable = ['name', 'starts_at', 'ends_at', 'is_active', 'closed_at', 'playoffs_enabled', 'prize', 'regular_ended_at', 'playoffs_drawn_at', 'playoff_draw'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at'   => 'date',
            'is_active' => 'boolean',
            'closed_at' => 'datetime',
            'playoffs_enabled' => 'boolean',
            'regular_ended_at' => 'datetime',
            'playoffs_drawn_at' => 'datetime',
            'playoff_draw' => 'array',
        ];
    }

    public function fixtures(): HasMany
    {
        return $this->hasMany(Fixture::class);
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

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    /** regular = a jogar a fase regular | regular_ended = tabela fechada | closed = temporada encerrada */
    public function phase(): string
    {
        if ($this->isClosed()) {
            return 'closed';
        }

        if ($this->playoffs_drawn_at) {
            return 'knockout';
        }

        return $this->regular_ended_at ? 'regular_ended' : 'regular';
    }

    public function qualifiers(): HasMany
    {
        return $this->hasMany(SeasonQualifier::class)->orderBy('position');
    }

    /**
     * A temporada que se mostra por defeito (Início, Classificação, Jogos e TV):
     * a principal, se estiver em curso; senão a mais recente que esteja em curso;
     * se não houver nenhuma em curso, a principal (já encerrada).
     */
    public static function current(): ?self
    {
        return static::active()->whereNull('closed_at')->latest('id')->first()
            ?? static::whereNull('closed_at')->latest('id')->first()
            ?? static::active()->latest('id')->first();
    }
}
