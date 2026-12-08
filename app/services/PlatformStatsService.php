<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\House;
use App\Support\Presence;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Números do dashboard da plataforma (todas as casas juntas).
 * Usa consultas directas à base de dados, que não passam pelo isolamento por casa.
 */
class PlatformStatsService
{
    private const MONTHS = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

    public function overview(): array
    {
        $since30 = now()->subDays(30);

        $houses = House::withCount(['players' => fn ($query) => $query->where('is_cpu', false), 'seasons', 'users'])
            ->with('owner')
            ->orderByDesc('id')
            ->get();

        // Jogos realizados e última actividade, por casa.
        $played = DB::table('fixtures')
            ->join('seasons', 'seasons.id', '=', 'fixtures.season_id')
            ->where('fixtures.status', Fixture::STATUS_PLAYED)
            ->groupBy('seasons.house_id')
            ->selectRaw('seasons.house_id as house_id, COUNT(*) as played, MAX(fixtures.played_at) as last_played')
            ->get()
            ->keyBy('house_id');

        $rows = $houses->map(function (House $house) use ($played) {
            $stat = $played->get($house->id);

            return (object) [
                'house'       => $house,
                'players'     => (int) $house->players_count,
                'seasons'     => (int) $house->seasons_count,
                'admins'      => (int) $house->users_count,
                'played'      => (int) ($stat->played ?? 0),
                'last_played' => ($stat && $stat->last_played) ? Carbon::parse($stat->last_played) : null,
                'online'       => Presence::within($house->last_seen_at, Presence::ONLINE_SECONDS),
                'admin_online' => Presence::within($house->last_admin_seen_at, Presence::ADMIN_SECONDS),
                'tv_online'    => Presence::within($house->last_tv_seen_at, Presence::TV_SECONDS),
                'last_seen'    => $house->last_seen_at,
                'seen_ago'     => Presence::ago($house->last_seen_at),
            ];
        });

        // Séries dos últimos 6 meses.
        $start = now()->startOfMonth()->subMonths(5);
        $keys  = [];
        $labels = [];

        for ($i = 0; $i < 6; $i++) {
            $month    = (clone $start)->addMonths($i);
            $keys[]   = $month->format('Y-m');
            $labels[] = self::MONTHS[$month->month - 1];
        }

        $housesByMonth = $this->countByMonth(
            DB::table('houses')->where('created_at', '>=', $start)->pluck('created_at'),
            $keys
        );

        $fixturesByMonth = $this->countByMonth(
            DB::table('fixtures')
                ->where('status', Fixture::STATUS_PLAYED)
                ->where('played_at', '>=', $start)
                ->pluck('played_at'),
            $keys
        );

        $kpis = [
            'houses'           => $houses->count(),
            'online'           => $rows->where('online', true)->count(),
            'houses_suspended' => $houses->filter(fn (House $h) => $h->isSuspended())->count(),
            'houses_new'       => DB::table('houses')->where('created_at', '>=', $since30)->count(),
            'players'          => DB::table('players')->where('is_cpu', false)->whereNull('deleted_at')->count(),
            'players_new'      => DB::table('players')->where('is_cpu', false)->whereNull('deleted_at')->where('created_at', '>=', $since30)->count(),
            'fixtures_played'  => DB::table('fixtures')->where('status', Fixture::STATUS_PLAYED)->count(),
            'fixtures_pending' => DB::table('fixtures')->where('status', Fixture::STATUS_SCHEDULED)->count(),
            'fixtures_30d'     => DB::table('fixtures')
                ->where('status', Fixture::STATUS_PLAYED)
                ->where('played_at', '>=', $since30)
                ->count(),
            'admins'           => DB::table('users')->whereNotNull('house_id')->count(),
            'unverified'       => DB::table('users')->whereNull('email_verified_at')->count(),
        ];

        $recentFixtures = DB::table('fixtures')
            ->join('seasons', 'seasons.id', '=', 'fixtures.season_id')
            ->join('houses', 'houses.id', '=', 'seasons.house_id')
            ->join('players as hp', 'hp.id', '=', 'fixtures.home_player_id')
            ->join('players as ap', 'ap.id', '=', 'fixtures.away_player_id')
            ->where('fixtures.status', Fixture::STATUS_PLAYED)
            ->orderByDesc('fixtures.played_at')
            ->orderByDesc('fixtures.id')
            ->limit(7)
            ->get([
                'houses.name as house', 'houses.slug as slug',
                'hp.name as home', 'ap.name as away',
                'fixtures.home_score', 'fixtures.away_score', 'fixtures.played_at',
            ])
            ->map(function ($f) {
                $f->played_at = $f->played_at ? Carbon::parse($f->played_at) : null;

                return $f;
            });

        return [
            'kpis'            => $kpis,
            'months'          => $labels,
            'housesByMonth'   => $housesByMonth,
            'fixturesByMonth' => $fixturesByMonth,
            'topHouses'       => $rows->where('played', '>', 0)->sortByDesc('played')->take(5)->values(),
            'recentFixtures'  => $recentFixtures,
            'recentHouses'    => $rows->take(5)->values(),
            'rows'            => $rows,
            'online'          => $rows->where('online', true)
                ->sortByDesc(fn ($r) => $r->last_seen?->timestamp ?? 0)
                ->values(),
        ];
    }

    /** @return int[] contagem por mês, pela ordem de $keys */
    private function countByMonth(Collection $dates, array $keys): array
    {
        $counts = array_fill_keys($keys, 0);

        foreach ($dates as $date) {
            $key = substr((string) $date, 0, 7);

            if (isset($counts[$key])) {
                $counts[$key]++;
            }
        }

        return array_values($counts);
    }
}
