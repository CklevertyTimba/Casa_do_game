<?php

namespace App\Services;

use App\Models\Award;
use App\Models\Fixture;
use App\Models\Season;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AwardService
{
    public function __construct(private StandingsService $standings)
    {
    }

    /**
     * Calcula e guarda os prémios da temporada.
     *  - Sem mata-mata: campeão = 1.º da tabela.
     *  - Com mata-mata: campeão = vencedor da final, e o 1.º da tabela ganha "Líder da fase regular".
     * Apaga primeiro os prémios anteriores, por isso é seguro repetir.
     */
    public function generate(Season $season): Collection
    {
        $table = $this->standings->table($season);

        if ($table->isEmpty()) {
            return collect();
        }

        $leader      = $table->first();
        $bestAttack  = $table->sortByDesc(fn ($r) => $r->goals_for / $r->played)->first();
        $bestDefense = $table->sortBy(fn ($r) => $r->goals_against / $r->played)->first();

        $leaderText = "{$leader->points} pontos em {$leader->played} jogos";

        $final    = $season->playoffs_enabled ? $season->fixtures()->where('stage', Fixture::STAGE_FINAL)->first() : null;
        $winnerId = $final?->winnerId();

        $awards = [];

        if ($final && $winnerId) {
            $awards[] = ['player_id' => $winnerId, 'type' => Award::CHAMPION, 'description' => $this->finalText($final, $winnerId)];
            $awards[] = ['player_id' => $leader->player_id, 'type' => Award::REGULAR_LEADER, 'description' => $leaderText];
        } else {
            $awards[] = ['player_id' => $leader->player_id, 'type' => Award::CHAMPION, 'description' => $leaderText];
        }

        $awards[] = [
            'player_id'   => $bestAttack->player_id,
            'type'        => Award::BEST_ATTACK,
            'description' => number_format($bestAttack->goals_for / $bestAttack->played, 2) . ' golos por jogo',
        ];
        $awards[] = [
            'player_id'   => $bestDefense->player_id,
            'type'        => Award::BEST_DEFENSE,
            'description' => number_format($bestDefense->goals_against / $bestDefense->played, 2) . ' golos sofridos por jogo',
        ];

        return DB::transaction(function () use ($season, $awards) {
            $season->awards()->delete();

            return collect(array_map(fn ($award) => $season->awards()->create($award), $awards));
        });
    }

    private function finalText(Fixture $final, int $winnerId): string
    {
        $homeWon = (int) $final->home_player_id === $winnerId;
        $for     = $homeWon ? $final->home_score : $final->away_score;
        $against = $homeWon ? $final->away_score : $final->home_score;

        $text = "Venceu a final por {$for}–{$against}";

        if ($final->home_pens !== null) {
            $penFor     = $homeWon ? $final->home_pens : $final->away_pens;
            $penAgainst = $homeWon ? $final->away_pens : $final->home_pens;
            $text       = "Venceu a final nos pénaltis ({$penFor}–{$penAgainst}) depois de {$for}–{$against}";
        }

        return $text;
    }
}
