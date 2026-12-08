<?php

namespace App\Http\Controllers;

use App\Models\Season;
use App\Services\PlayoffService;
use App\Services\StandingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StandingsController extends Controller
{
    public function __construct(private StandingsService $standings, private PlayoffService $playoffs)
    {
    }

    public function index(Request $request): View
    {
        $seasons = Season::orderByDesc('id')->get();

        $season = $request->filled('season')
            ? $seasons->firstWhere('id', $request->integer('season'))
            : Season::current();

        $season ??= $seasons->first();

        // Se a data de fim já passou e não faltam jogos, a fase regular termina sozinha.
        if ($season) {
            $this->playoffs->syncPhase($season);
            $season->refresh();
        }

        $table = $season ? $this->standings->table($season) : collect();

        $pending = $season ? $this->playoffs->pendingRegular($season) : 0;

        $bracket = ($season && $season->playoffs_enabled && $season->regular_ended_at)
            ? $this->playoffs->bracket($season)
            : null;
        $canRedraw = $season ? $this->playoffs->canRedraw($season) : false;

        return view('standings.index', compact('seasons', 'season', 'table', 'pending', 'bracket', 'canRedraw'));
    }
}
