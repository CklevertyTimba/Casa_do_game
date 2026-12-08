<?php

namespace App\Http\Controllers;

use App\Models\Award;
use App\Models\Season;
use App\Services\PlayoffService;
use App\Services\StatisticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, StatisticsService $statistics, PlayoffService $playoffs): View
    {
        // Temporada escolhida (?season=ID) ou a que se mostra por defeito.
        $season = $request->filled('season') ? Season::find($request->integer('season')) : null;
        $season ??= Season::current();

        if ($season) {
            $playoffs->syncPhase($season);
            $season->refresh();
        }

        // Temporadas para alternar: todas as que estão em curso (mais a escolhida, se já estiver encerrada).
        $leagues = Season::whereNull('closed_at')->orderByDesc('id')->get();

        if ($season && ! $leagues->contains('id', $season->id)) {
            $leagues->push($season);
        }

        $stats = $season ? $statistics->forSeason($season) : null;

        $champion = $season?->isClosed()
            ? $season->awards()->with('player')->where('type', Award::CHAMPION)->first()
            : null;

        return view('dashboard.index', compact('season', 'leagues', 'stats', 'champion'));
    }
}
