<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Season;

class StatisticsService
{
    public function __construct(private StandingsService $standings)
    {
    }

    /**
     * Reúne os números principais de uma temporada para o dashboard.
     */
    public function forSeason(Season $season): array
    {
        $table = $this->standings->table($season);

        $played = $season->fixtures()
            ->played()
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->get();

        $totalGoals = $played->sum(fn (Fixture $f) => $f->home_score + $f->away_score);

        $biggestWin = $played
            ->filter(fn (Fixture $f) => $f->home_score !== $f->away_score)
            ->sortByDesc(fn (Fixture $f) => abs($f->home_score - $f->away_score))
            ->first()
            ?->load(['homePlayer', 'awayPlayer']);

        return [
            'table'           => $table,
            'games_played'    => $played->count(),
            'games_scheduled' => $season->fixtures()->scheduled()->count(),
            'total_goals'     => $totalGoals,
            'avg_goals'       => $played->isNotEmpty() ? round($totalGoals / $played->count(), 2) : 0,

            'leader'          => $table->first(),
            'best_attack'     => $table->sortByDesc(fn ($r) => $r->goals_for / $r->played)->first(),
            'best_defense'    => $table->sortBy(fn ($r) => $r->goals_against / $r->played)->first(),
            'biggest_win'     => $biggestWin,

            'recent' => $season->fixtures()->played()
                ->with(['homePlayer', 'awayPlayer'])
                ->orderByDesc('played_at')->orderByDesc('id')
                ->limit(5)->get(),

            'upcoming' => $season->fixtures()->scheduled()
                ->with(['homePlayer', 'awayPlayer'])
                ->orderByRaw('round IS NULL')->orderBy('round')->orderBy('id')
                ->limit(5)->get(),
        ];
    }
}
