<?php

namespace App\Http\Controllers;

use App\Models\Season;
use App\Services\StandingsService;
use App\Support\CurrentHouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Os dados da classificação para o browser desenhar a imagem (PNG/JPG) em Definições da casa. */
class StandingsExportController extends Controller
{
    public function __construct(private StandingsService $standings)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $house  = CurrentHouse::get();
        $season = $request->filled('season') ? Season::find($request->integer('season')) : Season::current();

        abort_unless($season, 404, 'Ainda não há temporadas.');

        $rows = $this->standings->table($season)->map(fn ($r) => [
            'position' => (int) $r->position,
            'name'     => (string) $r->display_name,
            'nickname' => $r->display_nickname,
            'team'     => $r->display_team,
            'photo'    => $r->display_photo_url,
            'logo'     => $r->display_team_logo_url,
            'played'   => (int) $r->played,
            'wins'     => (int) $r->wins,
            'draws'    => (int) $r->draws,
            'losses'   => (int) $r->losses,
            'gf'       => (int) $r->goals_for,
            'ga'       => (int) $r->goals_against,
            'gd'       => (int) $r->goal_difference,
            'points'   => (int) $r->points,
        ])->values();

        return response()->json([
            'house'    => $house->name,
            'slug'     => $house->slug,
            'season'   => $season->name,
            'closed'   => $season->isClosed(),
            'playoffs' => (bool) $season->playoffs_enabled,
            'updated'  => now()->format('d/m/Y H:i'),
            'link'     => url('/c/' . $house->slug),
            'rows'     => $rows,
        ])->header('Cache-Control', 'no-store');
    }
}
