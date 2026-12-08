<?php

namespace App\Services;

use App\Models\Player;
use App\Models\Season;
use App\Models\Standing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StandingsService
{
    public const POINTS_WIN  = 3;
    public const POINTS_DRAW = 1;
    public const POINTS_LOSS = 0;

    /**
     * Reconstrói a classificação de uma temporada a partir de todos os jogos já realizados.
     * Como recalcula tudo do zero, é seguro chamar sempre que um resultado
     * for lançado, corrigido ou apagado.
     */
    public function recalculate(Season $season): void
    {
        $fixtures = $season->fixtures()
            ->played()
            ->where('stage', \App\Models\Fixture::STAGE_REGULAR)
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->get();

        $stats    = [];
        $noRowIds = $this->noRowIds($fixtures);

        foreach ($fixtures as $fixture) {
            // Quem não tem linha na tabela (o Computador e jogadores apagados) não soma nada,
            // mas o ADVERSÁRIO conta o jogo normalmente: ninguém é prejudicado.
            if (! in_array((int) $fixture->home_player_id, $noRowIds, true)) {
                $this->addResult($stats, $fixture->home_player_id, $fixture->home_score, $fixture->away_score);
            }

            if (! in_array((int) $fixture->away_player_id, $noRowIds, true)) {
                $this->addResult($stats, $fixture->away_player_id, $fixture->away_score, $fixture->home_score);
            }
        }

        DB::transaction(function () use ($season, $stats) {
            $season->standings()->delete();

            foreach ($stats as $playerId => $row) {
                $season->standings()->create(['player_id' => $playerId] + $row);
            }
        });
    }

    /** @return int[] jogadores que não aparecem na tabela: o Computador e os jogadores apagados */
    private function noRowIds(Collection $fixtures): array
    {
        $ids = $fixtures->pluck('home_player_id')
            ->merge($fixtures->pluck('away_player_id'))
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return Player::withTrashed()
            ->whereIn('id', $ids)
            ->where(function ($query) {
                $query->where('is_cpu', true)->orWhereNotNull('deleted_at');
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Devolve a tabela classificativa ordenada, com a propriedade "position" (1, 2, 3...).
     */
    public function table(Season $season): Collection
    {
        return $season->standings()
            ->with('player')
            ->get()
            ->sortBy([
                ['points', 'desc'],
                ['goal_difference', 'desc'],
                ['goals_for', 'desc'],
                ['player.name', 'asc'],
            ])
            ->values()
            ->each(function (Standing $row, int $index) {
                $row->position = $index + 1;
            });
    }

    /**
     * Soma o resultado de um jogo às estatísticas de um jogador.
     */
    private function addResult(array &$stats, int $playerId, int $goalsFor, int $goalsAgainst): void
    {
        $stats[$playerId] ??= [
            'played' => 0, 'wins' => 0, 'draws' => 0, 'losses' => 0,
            'goals_for' => 0, 'goals_against' => 0, 'points' => 0,
        ];

        $stats[$playerId]['played']++;
        $stats[$playerId]['goals_for']     += $goalsFor;
        $stats[$playerId]['goals_against'] += $goalsAgainst;

        if ($goalsFor > $goalsAgainst) {
            $stats[$playerId]['wins']++;
            $stats[$playerId]['points'] += self::POINTS_WIN;
        } elseif ($goalsFor === $goalsAgainst) {
            $stats[$playerId]['draws']++;
            $stats[$playerId]['points'] += self::POINTS_DRAW;
        } else {
            $stats[$playerId]['losses']++;
            $stats[$playerId]['points'] += self::POINTS_LOSS;
        }
    }
}
