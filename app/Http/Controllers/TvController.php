<?php

namespace App\Http\Controllers;

use App\Models\Award;
use App\Models\Season;
use App\Services\PlayoffService;
use App\Support\Icons;
use App\Services\StatisticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TvController extends Controller
{
    public function __construct(private StatisticsService $statistics, private PlayoffService $playoffs)
    {
    }

    /**
     * Página de TV: já vem com os dados iniciais embutidos
     * e depois pede dados novos de tempos a tempos.
     */
    public function ranking(Request $request): View
    {
        $season = $this->resolveSeason($request);

        return view('tv.ranking', [
            'season'  => $season,
            'payload' => $season ? $this->payload($season) : null,
            'dataUrl' => $season ? route('tv.data', ['season' => $season->id]) : null,
        ]);
    }

    /**
     * Endpoint JSON que a página de TV consulta para se actualizar.
     */
    public function data(Request $request): JsonResponse
    {
        $season = $this->resolveSeason($request);

        abort_unless($season, 404);

        return response()->json($this->payload($season));
    }

    private function resolveSeason(Request $request): ?Season
    {
        $season = $request->filled('season')
            ? Season::find($request->integer('season'))
            : null;

        return $season ?? Season::current();
    }

    /** Dados do mata-mata para os ecrãs da TV (null se a temporada não tem mata-mata a decorrer). */
    private function playoffsPayload(Season $season): ?array
    {
        if (! $season->playoffs_enabled || ! $season->regular_ended_at) {
            return null;
        }

        $bracket = $this->playoffs->bracket($season);
        $drawnAt = $season->playoffs_drawn_at;

        return [
            'screen'       => $this->playoffs->tvScreen($season),
            'k'            => $bracket['k'],
            'prize'        => $season->prize,
            'rounds'       => $bracket['rounds'],
            'qualified'    => $bracket['qualified'],
            'champion'     => $bracket['champion'],
            'draw_key'     => $drawnAt ? $season->id . '-' . $drawnAt->timestamp : null,
            'drawn_recent' => (bool) ($drawnAt && $drawnAt->gt(now()->subMinutes(10))),
            'draw_order'   => $this->playoffs->drawOrder($season),
            'trophy'       => Icons::html('trophy', '🏆', 96),
        ];
    }

    private function payload(Season $season): array
    {
        $stats = $this->statistics->forSeason($season);

        $champion = null;
        if ($season->isClosed()) {
            $award = $season->awards()->with('player')->where('type', Award::CHAMPION)->first();

            $champion = $award
                ? ($stats['table']->firstWhere('player_id', $award->player_id)?->display_name ?? $award->player->name)
                : null;
        }

        return [
            'season'   => $season->name,
            'closed'   => $season->isClosed(),
            'champion' => $champion,
            'playoffs' => $this->playoffsPayload($season),

            'table' => $stats['table']->map(fn ($r) => [
                'position'        => $r->position,
                'name'            => $r->display_name,
                'nickname'        => $r->display_nickname,
                'logo'            => $r->display_team_logo_url,
                'played'          => $r->played,
                'wins'            => $r->wins,
                'draws'           => $r->draws,
                'losses'          => $r->losses,
                'goal_difference' => $r->goal_difference,
                'points'          => $r->points,
            ])->values()->all(),

            'recent' => $stats['recent']->map(fn ($f) => [
                'home'       => $f->homePlayer->name,
                'away'       => $f->awayPlayer->name,
                'home_score' => $f->home_score,
                'away_score' => $f->away_score,
            ])->values()->all(),

            'upcoming' => $stats['upcoming']->map(fn ($f) => [
                'home'  => $f->homePlayer->name,
                'away'  => $f->awayPlayer->name,
                'round' => $f->round,
            ])->values()->all(),
        ];
    }
}
