<?php

namespace App\Services;

use App\Models\Player;
use App\Models\Season;
use Illuminate\Support\Facades\DB;

/**
 * Apaga um jogador SEM afectar ninguém:
 *
 *  - Os jogos que ele fez FICAM no histórico, por isso os adversários mantêm os pontos
 *    (e golos, vitórias, etc.) que ganharam contra ele.
 *  - Só ele sai da classificação das temporadas em curso e deixa de poder ser escolhido
 *    para jogos novos.
 *  - Jogos agendados que ele ainda não jogou são cancelados (não afectam pontos).
 *  - Temporadas encerradas ficam exactamente como estão (classificação final e prémios).
 *  - O jogador fica "arquivado" (apagado com soft delete) para o histórico mostrar o
 *    nome. O nome fica livre para outro jogador.
 */
class PlayerRemovalService
{
    public function __construct(
        private StandingsService $standings,
        private ImageService $images,
        private PlayoffService $playoffs,
    ) {
    }

    /** @return array{games_kept: int, scheduled_removed: int, closed_seasons: int} */
    public function remove(Player $player): array
    {
        $gamesKept = $player->fixtures()->played()->count();
        $seasons   = Season::whereIn('id', $player->fixtures()->pluck('season_id')->unique()->values())->get();

        [$open, $closed, $scheduledRemoved, $files] = DB::transaction(function () use ($player, $seasons) {
            $open             = [];
            $closed           = 0;
            $scheduledRemoved = 0;

            foreach ($seasons as $season) {
                if ($season->isClosed()) {
                    $closed++;

                    continue;
                }

                // Só se cancelam os jogos que ainda não foram jogados.
                $scheduledRemoved += $season->fixtures()
                    ->scheduled()
                    ->where(function ($query) use ($player) {
                        $query->where('home_player_id', $player->id)
                            ->orWhere('away_player_id', $player->id);
                    })
                    ->delete();

                $open[] = $season;
            }

            // As temporadas encerradas guardam cópias da foto e do logo: os originais já não fazem falta.
            $files = [$player->photo, $player->team_logo];
            $player->forceFill(['photo' => null, 'team_logo' => null])->save();
            $player->delete();

            return [$open, $closed, $scheduledRemoved, $files];
        });

        foreach ($files as $file) {
            $this->images->delete($file);
        }

        // Já com o jogador apagado: a linha dele sai da tabela e as dos adversários mantêm-se.
        foreach ($open as $season) {
            $this->standings->recalculate($season);
            $this->playoffs->afterPlayerRemoved($season);
        }

        return [
            'games_kept'        => $gamesKept,
            'scheduled_removed' => $scheduledRemoved,
            'closed_seasons'    => $closed,
        ];
    }
}
