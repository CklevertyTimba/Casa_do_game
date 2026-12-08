<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\Season;
use App\Services\StandingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Histórico de jogos de um jogador (abre ao clicar nele na classificação).
 * Página pública, como a própria classificação.
 */
class PlayerHistoryController extends Controller
{
    public function __construct(private StandingsService $standings)
    {
    }

    public function show(Request $request, Player $player): View
    {
        // O Computador não tem página: nunca aparece na classificação.
        abort_if($player->is_cpu, 404);

        $seasons = Season::whereIn('id', $player->fixtures()->played()->pluck('season_id')->unique()->values())
            ->orderByDesc('id')
            ->get();

        // Temporada: ?season=ID, ?season=all, ou (sem nada) a principal se ele jogou nela, senão a mais recente.
        $choice = $request->query('season');

        if ($choice === 'all') {
            $season = null;
        } elseif ($choice !== null && $seasons->firstWhere('id', (int) $choice)) {
            $season = $seasons->firstWhere('id', (int) $choice);
        } else {
            $season = $seasons->firstWhere('is_active', true) ?? $seasons->first();
        }

        $query = $player->fixtures()
            ->played()
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->with(['homePlayer', 'awayPlayer', 'season']);

        if ($season) {
            $query->where('season_id', $season->id);
        }

        // Do jogo mais recente para o mais antigo.
        $games = $query->orderByDesc('played_at')->orderByDesc('id')->get()
            ->map(function (Fixture $fixture) use ($player) {
                $isHome = (int) $fixture->home_player_id === (int) $player->id;
                $for     = $isHome ? $fixture->home_score : $fixture->away_score;
                $against = $isHome ? $fixture->away_score : $fixture->home_score;

                return (object) [
                    'fixture'  => $fixture,
                    'is_home'  => $isHome,
                    'opponent' => $isHome ? $fixture->awayPlayer : $fixture->homePlayer,
                    'for'      => $for,
                    'against'  => $against,
                    'stage'    => $fixture->stage,
                    'result'   => $for > $against ? 'V' : ($for === $against ? 'E' : 'D'),
                ];
            });

        // As estatísticas e os pontos contam só a fase regular (o mata-mata aparece na lista com a sua fase).
        $regular = $games->where('stage', 'regular');

        $wins   = $regular->where('result', 'V')->count();
        $draws  = $regular->where('result', 'E')->count();
        $losses = $regular->where('result', 'D')->count();

        $stats = [
            'played' => $regular->count(),
            'wins'   => $wins,
            'draws'  => $draws,
            'losses' => $losses,
            'gf'     => (int) $regular->sum('for'),
            'ga'     => (int) $regular->sum('against'),
            'points' => $wins * StandingsService::POINTS_WIN
                      + $draws * StandingsService::POINTS_DRAW
                      + $losses * StandingsService::POINTS_LOSS,
        ];
        $stats['gd'] = $stats['gf'] - $stats['ga'];

        // Forma: os 5 jogos mais recentes, do mais antigo para o mais recente.
        $form = $games->take(5)->pluck('result')->reverse()->values();

        // Posição na tabela e dados "como eram" (numa temporada encerrada vêm da fotografia guardada).
        $standing = $season
            ? $this->standings->table($season)->firstWhere('player_id', $player->id)
            : null;

        return view('standings.player', [
            'player'   => $player,
            'name'     => $standing?->display_name ?? $player->name,
            'nickname' => $standing ? $standing->display_nickname : $player->nickname,
            'team'     => $standing ? $standing->display_team : $player->favorite_team,
            'photoUrl' => $standing ? $standing->display_photo_url : $player->photo_url,
            'logoUrl'  => $standing ? $standing->display_team_logo_url : $player->team_logo_url,
            'position' => $standing?->position,
            'seasons'  => $seasons,
            'season'   => $season,
            'stats'    => $stats,
            'form'     => $form,
            'games'    => $games,
        ]);
    }
}
