<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\Season;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fase regular -> sorteio -> quartos de final -> semi-finais (2 rodadas) -> final -> temporada encerrada.
 *
 *  - Os 8 melhores da tabela (mínimo 4) entram no mata-mata; o sorteio coloca-os ao acaso nas 8 vagas.
 *  - Com menos de 8, os melhores classificados têm "folga" nos quartos (passam directo).
 *  - Quartos e final: jogo único (pénaltis se empatar).
 *  - Semi-final: 2 rodadas. Cada rodada dá pontos como na liga (vitória 3, empate 1 cada). Soma-se as duas;
 *    se ficarem iguais depois da rodada 2, decidem os pénaltis.
 *  - Os jogos de cada fase só são criados quando a anterior acaba. Depois da final a temporada encerra sozinha.
 */
class PlayoffService
{
    public const MAX_PLAYERS = 8;
    public const MIN_PLAYERS = 4;
    public const CHAMPION_SCREEN_MINUTES = 15;

    private const RANK = [
        Fixture::STAGE_R1    => 1,
        Fixture::STAGE_SEMI  => 2,
        Fixture::STAGE_FINAL => 3,
    ];

    public function __construct(
        private StandingsService $standings,
        private AwardService $awards,
        private SeasonArchiveService $archive,
    ) {
    }

    // ------------------------------------------------------------------ fase regular

    public function pendingRegular(Season $season): int
    {
        return $season->fixtures()->scheduled()->where('stage', Fixture::STAGE_REGULAR)->count();
    }

    /** Sem tarefas agendadas: ao abrir a página, vê-se se a data de fim já passou e não faltam jogos. */
    public function syncPhase(Season $season): void
    {
        if (! $season->playoffs_enabled || $season->regular_ended_at || $season->isClosed()) {
            return;
        }

        if (! $season->ends_at || ! $season->ends_at->copy()->endOfDay()->isPast()) {
            return;
        }

        if ($this->pendingRegular($season) > 0) {
            return;
        }

        $this->endRegular($season);
    }

    /** @return int número de jogos por jogar que foram cancelados */
    public function endRegular(Season $season, bool $cancelPending = false): int
    {
        return DB::transaction(function () use ($season, $cancelPending) {
            $cancelled = 0;

            if ($cancelPending) {
                $cancelled = $season->fixtures()->scheduled()->where('stage', Fixture::STAGE_REGULAR)->delete();
            }

            $this->standings->recalculate($season);
            $this->storeQualifiers($season);
            $season->update(['regular_ended_at' => now()]);

            return $cancelled;
        });
    }

    /** Volta a calcular quem está qualificado (por exemplo, se um qualificado foi apagado). */
    public function requalify(Season $season): void
    {
        DB::transaction(function () use ($season) {
            $this->standings->recalculate($season);
            $this->storeQualifiers($season);
        });
    }

    public function reopenRegular(Season $season): void
    {
        DB::transaction(function () use ($season) {
            $season->qualifiers()->delete();
            $season->update(['regular_ended_at' => null]);
        });
    }

    private function storeQualifiers(Season $season): void
    {
        $table = $this->standings->table($season)->take(self::MAX_PLAYERS);

        $season->qualifiers()->delete();

        foreach ($table as $row) {
            $season->qualifiers()->create([
                'player_id' => $row->player_id,
                'position'  => $row->position,
                'role'      => 'knockout',
            ]);
        }
    }

    // ------------------------------------------------------------------ sorteio

    public function canRedraw(Season $season): bool
    {
        return $season->playoffs_drawn_at !== null
            && ! $season->isClosed()
            && ! $season->fixtures()
                ->where('stage', '!=', Fixture::STAGE_REGULAR)
                ->where('status', Fixture::STATUS_PLAYED)
                ->exists();
    }

    /**
     * Sorteia as 8 vagas dos quartos. Os melhores classificados ficam com a folga quando há menos de 8.
     * Os lugares ficam guardados no registo do sorteio (pares 1-2, 3-4, 5-6, 7-8 = jogos dos quartos).
     */
    public function draw(Season $season, bool $redraw = false): void
    {
        DB::transaction(function () use ($season, $redraw) {
            if ($redraw) {
                $season->fixtures()->where('stage', '!=', Fixture::STAGE_REGULAR)->delete();
            }

            $ids   = $season->qualifiers()->orderBy('position')->pluck('player_id')->map(fn ($id) => (int) $id)->values()->all();
            $seats = $this->buildSeats($ids);

            for ($i = 0; $i < 4; $i++) {
                $a = $seats[2 * $i];
                $b = $seats[2 * $i + 1];

                if ($a && $b) {
                    $this->make($season, Fixture::STAGE_R1, $a, $b, $i + 1, null);
                }
            }

            $log   = $season->playoff_draw ?? [];
            $log[] = ['at' => now()->toIso8601String(), 'redraw' => $redraw, 'seats' => $seats];

            $season->update(['playoffs_drawn_at' => now(), 'playoff_draw' => $log]);
        });

        $this->advance($season->refresh());
    }

    /** @param int[] $ids jogadores por ordem de classificação (1.º, 2.º, ...) @return array<int, int|null> 8 lugares */
    private function buildSeats(array $ids): array
    {
        $byes  = self::MAX_PLAYERS - count($ids);
        $seats = array_fill(0, 8, null);
        $pairs = $this->shuffle([0, 1, 2, 3]);

        // Os melhores classificados ficam sozinhos num jogo (folga), em jogos escolhidos ao acaso.
        foreach (array_slice($pairs, 0, $byes) as $k => $pair) {
            $seats[2 * $pair + random_int(0, 1)] = $ids[$k];
        }

        $rest = $this->shuffle(array_slice($ids, $byes));
        $next = 0;

        foreach (array_slice($pairs, $byes) as $pair) {
            $seats[2 * $pair]     = $rest[$next++];
            $seats[2 * $pair + 1] = $rest[$next++];
        }

        return $seats;
    }

    /** Cancela o mata-mata: apaga jogos e qualificados e volta ao modo normal. */
    public function cancel(Season $season): void
    {
        DB::transaction(function () use ($season) {
            $season->fixtures()->where('stage', '!=', Fixture::STAGE_REGULAR)->delete();
            $season->qualifiers()->delete();
            $season->update([
                'playoffs_enabled'  => false,
                'regular_ended_at'  => null,
                'playoffs_drawn_at' => null,
                'playoff_draw'      => null,
            ]);
        });
    }

    /** Fisher-Yates com números aleatórios seguros do servidor. */
    private function shuffle(array $items): array
    {
        for ($i = count($items) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        }

        return $items;
    }

    /** @return array<int, int|null> os 8 lugares do último sorteio */
    public function seats(Season $season): array
    {
        $log  = $season->playoff_draw ?? [];
        $last = end($log) ?: null;

        return $last['seats'] ?? [];
    }

    // ------------------------------------------------------------------ rodadas

    /** Um resultado não se altera se a fase seguinte já foi jogada. */
    public function isLocked(Fixture $fixture): bool
    {
        $rank = self::RANK[$fixture->stage] ?? 0;

        return $fixture->season->fixtures()
            ->where('status', Fixture::STATUS_PLAYED)
            ->get()
            ->contains(fn (Fixture $f) => (self::RANK[$f->stage] ?? 0) > $rank);
    }

    /** Cria as semi-finais e a final quando já se sabe quem joga, e encerra a temporada depois da final. */
    public function advance(Season $season): void
    {
        for ($i = 0; $i < 8; $i++) {
            if (! DB::transaction(fn () => $this->step($season))) {
                break;
            }
        }

        $this->closeIfFinished($season);
    }

    private function step(Season $season): bool
    {
        $seats = $this->seats($season);

        if (count($seats) !== 8) {
            return false;
        }

        $fx      = $season->fixtures()->where('stage', '!=', Fixture::STAGE_REGULAR)->orderBy('id')->get();
        $quarter = $fx->where('stage', Fixture::STAGE_R1)->keyBy('slot');
        $semi    = $fx->where('stage', Fixture::STAGE_SEMI)->groupBy('slot');
        $final   = $fx->firstWhere('stage', Fixture::STAGE_FINAL);

        // Vencedores dos quartos (quem tem folga passa directo).
        $winners = [];
        for ($i = 0; $i < 4; $i++) {
            $a = $seats[2 * $i];
            $b = $seats[2 * $i + 1];
            $winners[$i] = ($a && $b) ? $quarter->get($i + 1)?->winnerId() : ($a ?: $b);
        }

        $changed = false;

        foreach ([[1, 0, 1], [2, 2, 3]] as [$slot, $x, $y]) {
            if ($winners[$x] && $winners[$y]) {
                $legs = $semi->get($slot, collect());

                foreach ([1 => [$winners[$x], $winners[$y]], 2 => [$winners[$y], $winners[$x]]] as $leg => [$home, $away]) {
                    $changed = $this->ensure($season, Fixture::STAGE_SEMI, $legs->firstWhere('leg', $leg), $home, $away, $slot, $leg) || $changed;
                }
            }
        }

        $w1 = $this->tieResult($semi->get(1, collect()))['winner'];
        $w2 = $this->tieResult($semi->get(2, collect()))['winner'];

        if ($w1 && $w2) {
            $changed = $this->ensure($season, Fixture::STAGE_FINAL, $final, $w1, $w2, 1, null) || $changed;
        }

        return $changed;
    }

    /** Garante que o jogo existe com estes dois jogadores (refaz-o se mudaram e ainda não foi jogado). */
    private function ensure(Season $season, string $stage, ?Fixture $existing, int $home, int $away, int $slot, ?int $leg): bool
    {
        if ($existing) {
            $same = (int) $existing->home_player_id === $home && (int) $existing->away_player_id === $away;

            if ($same || $existing->isPlayed()) {
                return false;
            }

            $existing->delete();
        }

        $this->make($season, $stage, $home, $away, $slot, $leg);

        return true;
    }

    private function make(Season $season, string $stage, int $home, int $away, int $slot, ?int $leg): Fixture
    {
        $fixture = Fixture::create([
            'season_id'      => $season->id,
            'home_player_id' => $home,
            'away_player_id' => $away,
            'stage'          => $stage,
            'round'          => $leg ?? 1,
            'slot'           => $slot,
            'leg'            => $leg,
            'status'         => Fixture::STATUS_SCHEDULED,
        ]);

        $this->walkoverIfNeeded($fixture, $season);

        return $fixture;
    }

    // ------------------------------------------------------------------ semi-finais (2 rodadas)

    /** @return array<int, int> pontos de cada jogador num jogo (vitória 3, empate 1 cada) */
    private function legPoints(Fixture $f): array
    {
        $h = (int) $f->home_player_id;
        $a = (int) $f->away_player_id;

        if ($f->home_score > $f->away_score) {
            return [$h => 3, $a => 0];
        }

        return $f->home_score < $f->away_score ? [$h => 0, $a => 3] : [$h => 1, $a => 1];
    }

    /**
     * Resultado de uma semi-final: soma dos pontos das duas rodadas; se ficarem iguais, pénaltis da rodada 2.
     *
     * @return array{winner: ?int, pts: array<int,int>, played: int}
     */
    public function tieResult(Collection $legs): array
    {
        $legs   = $legs->sortBy('leg')->values();
        $pts    = [];
        $played = 0;

        foreach ($legs as $f) {
            if (! $f->isPlayed() || $f->home_score === null || $f->away_score === null) {
                continue;
            }

            $played++;
            foreach ($this->legPoints($f) as $pid => $p) {
                $pts[$pid] = ($pts[$pid] ?? 0) + $p;
            }
        }

        $winner = null;

        if ($legs->count() === 2 && $played === 2 && count($pts) === 2) {
            [$x, $y] = array_keys($pts);

            if ($pts[$x] !== $pts[$y]) {
                $winner = $pts[$x] > $pts[$y] ? $x : $y;
            } else {
                $l2 = $legs[1];

                if ($l2->home_pens !== null && $l2->away_pens !== null && $l2->home_pens !== $l2->away_pens) {
                    $winner = (int) ($l2->home_pens > $l2->away_pens ? $l2->home_player_id : $l2->away_player_id);
                }
            }
        }

        return ['winner' => $winner, 'pts' => $pts, 'played' => $played];
    }

    /** O que o formulário do resultado deve pedir: pénaltis quando empata ('draw'), só se os pontos ficarem iguais ('level') ou nunca. */
    public function penHint(Fixture $f): array
    {
        if ($f->stage !== Fixture::STAGE_SEMI) {
            return ['mode' => 'draw', 'h0' => 0, 'a0' => 0, 'blocked' => null];
        }

        if ((int) $f->leg === 1) {
            return ['mode' => 'never', 'h0' => 0, 'a0' => 0, 'blocked' => null];
        }

        $leg1 = $f->season->fixtures()->where('stage', Fixture::STAGE_SEMI)->where('slot', $f->slot)->where('leg', 1)->first();

        if (! $leg1 || ! $leg1->isPlayed()) {
            return ['mode' => 'level', 'h0' => 0, 'a0' => 0, 'blocked' => 'Lança primeiro o resultado da rodada 1 desta semi-final.'];
        }

        $pts = $this->legPoints($leg1);

        return [
            'mode'    => 'level',
            'h0'      => $pts[(int) $f->home_player_id] ?? 0,
            'a0'      => $pts[(int) $f->away_player_id] ?? 0,
            'blocked' => null,
        ];
    }

    /** Estes golos exigem pénaltis? */
    public function pensNeeded(Fixture $f, int $homeScore, int $awayScore): bool
    {
        $hint = $this->penHint($f);

        if ($hint['mode'] === 'never') {
            return false;
        }

        if ($hint['mode'] === 'draw') {
            return $homeScore === $awayScore;
        }

        [$ph, $pa] = $homeScore > $awayScore ? [3, 0] : ($homeScore < $awayScore ? [0, 3] : [1, 1]);

        return $hint['h0'] + $ph === $hint['a0'] + $pa;
    }

    // ------------------------------------------------------------------ jogadores apagados

    /** Se um dos jogadores foi apagado, o adversário passa (3-0). Se foram os dois, passa o melhor classificado. */
    public function walkoverIfNeeded(Fixture $fixture, Season $season): void
    {
        if ($fixture->isPlayed()) {
            return;
        }

        $gone = Player::withTrashed()
            ->whereIn('id', [$fixture->home_player_id, $fixture->away_player_id])
            ->whereNotNull('deleted_at')
            ->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (! $gone) {
            return;
        }

        $homeGone = in_array((int) $fixture->home_player_id, $gone, true);
        $awayGone = in_array((int) $fixture->away_player_id, $gone, true);

        if ($homeGone && $awayGone) {
            $seed     = $season->qualifiers()->pluck('position', 'player_id');
            $homeWins = ($seed[$fixture->home_player_id] ?? 99) <= ($seed[$fixture->away_player_id] ?? 99);
        } else {
            $homeWins = $awayGone;
        }

        $fixture->update([
            'home_score' => $homeWins ? 3 : 0,
            'away_score' => $homeWins ? 0 : 3,
            'status'     => Fixture::STATUS_PLAYED,
            'played_at'  => now(),
        ]);
    }

    /** Chamado quando um jogador é apagado a meio do mata-mata. */
    public function afterPlayerRemoved(Season $season): void
    {
        if (! $season->playoffs_enabled || ! $season->regular_ended_at || $season->isClosed()) {
            return;
        }

        if (! $season->playoffs_drawn_at) {
            $this->requalify($season);

            return;
        }

        foreach ($season->fixtures()->scheduled()->where('stage', '!=', Fixture::STAGE_REGULAR)->get() as $fixture) {
            $this->walkoverIfNeeded($fixture, $season);
        }

        $this->advance($season);
    }

    // ------------------------------------------------------------------ fim

    private function closeIfFinished(Season $season): void
    {
        $season->refresh();

        if ($season->isClosed()) {
            return;
        }

        $final = $season->fixtures()->where('stage', Fixture::STAGE_FINAL)->first();

        if ($final && $final->winnerId()) {
            $this->closeSeason($season);
        }
    }

    /** O mesmo que o botão "Encerrar", feito sozinho depois da final. */
    public function closeSeason(Season $season): void
    {
        DB::transaction(function () use ($season) {
            $this->standings->recalculate($season);
            $this->awards->generate($season);
            $this->archive->archive($season);
            $season->update(['closed_at' => now()]);
        });
    }

    // ------------------------------------------------------------------ TV

    /** Que ecrã a TV mostra: quarters | semis | finalists | champion | null (a classificação normal). */
    public function tvScreen(Season $season): ?string
    {
        if (! $season->playoffs_enabled || ! $season->playoffs_drawn_at) {
            return null;
        }

        $fx    = $season->fixtures()->where('stage', '!=', Fixture::STAGE_REGULAR)->get();
        $final = $fx->firstWhere('stage', Fixture::STAGE_FINAL);

        if ($final && $final->winnerId()) {
            $at = $final->played_at ?? $season->closed_at;

            // O campeão fica no ecrã durante um tempo e depois a TV volta à classificação.
            return ($at && $at->gt(now()->subMinutes(self::CHAMPION_SCREEN_MINUTES))) ? 'champion' : null;
        }

        if ($final) {
            return 'finalists';
        }

        return $fx->contains('stage', Fixture::STAGE_SEMI) ? 'semis' : 'quarters';
    }

    /** Os 8 lugares do último sorteio, pela ordem em que a TV os revela. */
    public function drawOrder(Season $season): array
    {
        $seats = $this->seats($season);

        if (count($seats) !== 8) {
            return [];
        }

        $q = $season->qualifiers()->with('player')->get()->keyBy('player_id');

        return collect($seats)->map(function ($id) use ($q) {
            if (! $id) {
                return ['name' => 'Folga', 'seed' => null, 'bye' => true];
            }

            $row = $q->get($id);

            return ['name' => $row?->player?->name ?? '—', 'seed' => (int) ($row->position ?? 0), 'bye' => false];
        })->values()->all();
    }

    // ------------------------------------------------------------------ diagrama

    /** Tudo o que o diagrama (Classificação e TV) precisa, já pronto a desenhar. */
    public function bracket(Season $season): array
    {
        $q    = $season->qualifiers()->with('player')->get();
        $info = [];

        foreach ($q as $row) {
            $info[(int) $row->player_id] = [
                'name' => $row->player?->name ?? '—',
                'nick' => $row->player?->nickname,
                'seed' => (int) $row->position,
            ];
        }

        $seats = $this->seats($season);
        $drawn = $season->playoffs_drawn_at !== null && count($seats) === 8;

        $fx    = $season->fixtures()->where('stage', '!=', Fixture::STAGE_REGULAR)->orderBy('id')->get();
        $qFx   = $fx->where('stage', Fixture::STAGE_R1)->keyBy('slot');
        $sFx   = $fx->where('stage', Fixture::STAGE_SEMI)->groupBy('slot');
        $final = $fx->firstWhere('stage', Fixture::STAGE_FINAL);

        $scoreOf = function (?Fixture $f, ?int $pid): ?int {
            if (! $f || ! $pid || ! $f->isPlayed() || $f->home_score === null) {
                return null;
            }

            return (int) $f->home_player_id === $pid ? $f->home_score : $f->away_score;
        };

        $side = function (?int $pid, ?int $score = null, ?bool $win = null) use ($info): array {
            if ($pid === null) {
                return ['name' => '', 'nick' => null, 'seed' => null, 'score' => null, 'win' => null, 'tbd' => true, 'bye' => false];
            }

            return [
                'name'  => $info[$pid]['name'] ?? '—',
                'nick'  => $info[$pid]['nick'] ?? null,
                'seed'  => $info[$pid]['seed'] ?? null,
                'score' => $score,
                'win'   => $win,
                'tbd'   => false,
                'bye'   => false,
            ];
        };

        $bye = ['name' => 'Folga', 'nick' => null, 'seed' => null, 'score' => null, 'win' => null, 'tbd' => false, 'bye' => true];

        // pénaltis escritos do ponto de vista de $firstId ("4–3" = $firstId marcou 4)
        $pensText = function (?Fixture $f, ?int $firstId): ?string {
            if (! $f || ! $firstId || $f->home_pens === null) {
                return null;
            }

            return (int) $f->home_player_id === $firstId ? "{$f->home_pens}–{$f->away_pens}" : "{$f->away_pens}–{$f->home_pens}";
        };

        // ----- quartos
        $quarters = [];
        $qwin     = [null, null, null, null];

        for ($i = 0; $i < 4; $i++) {
            $a = $drawn ? ($seats[2 * $i] ?? null) : null;
            $b = $drawn ? ($seats[2 * $i + 1] ?? null) : null;

            if ($a && $b) {
                $f = $qFx->get($i + 1);
                $w = $f?->winnerId();

                $quarters[$i] = [
                    'a'    => $side($a, $scoreOf($f, $a), $w ? $w === $a : null),
                    'b'    => $side($b, $scoreOf($f, $b), $w ? $w === $b : null),
                    'pens' => $pensText($f, $a),
                ];
                $qwin[$i] = $w;
            } elseif ($a || $b) {
                $quarters[$i] = ['a' => $side($a ?: $b, null, true), 'b' => $bye, 'pens' => null];
                $qwin[$i]     = $a ?: $b;
            } else {
                $quarters[$i] = ['a' => $side(null), 'b' => $side(null), 'pens' => null];
            }
        }

        // ----- semi-finais (2 rodadas)
        $semis   = [];
        $winners = [];

        foreach ([1, 2] as $slot) {
            $x    = $qwin[2 * ($slot - 1)];
            $y    = $qwin[2 * ($slot - 1) + 1];
            $legF = ($sFx->get($slot) ?? collect())->sortBy('leg')->values();
            $tie  = $this->tieResult($legF);
            $win  = $tie['winner'];
            $legs = [];

            foreach ([1, 2] as $n) {
                $lf     = $legF->firstWhere('leg', $n);
                $legs[] = [
                    'played' => (bool) ($lf && $lf->isPlayed() && $lf->home_score !== null),
                    'a'      => $scoreOf($lf, $x),
                    'b'      => $scoreOf($lf, $y),
                ];
            }

            $semis[] = [
                'a'      => $side($x, $tie['played'] > 0 && $x ? ($tie['pts'][$x] ?? 0) : null, $win && $x ? $win === $x : null),
                'b'      => $side($y, $tie['played'] > 0 && $y ? ($tie['pts'][$y] ?? 0) : null, $win && $y ? $win === $y : null),
                'legs'   => $legs,
                'pens'   => $pensText($legF->firstWhere('leg', 2), $x),
                'winner' => $win,
            ];
            $winners[] = $win;
        }

        // ----- final
        $f1 = $winners[0] ?? null;
        $f2 = $winners[1] ?? null;
        $fw = $final?->winnerId();

        $fin = [
            $side($f1, $scoreOf($final, $f1), $fw && $f1 ? $fw === $f1 : null),
            $side($f2, $scoreOf($final, $f2), $fw && $f2 ? $fw === $f2 : null),
        ];

        $champion  = null;
        $finalText = null;

        if ($fw) {
            $other      = $fw === $f1 ? $f2 : $f1;
            $champion   = ['name' => $info[$fw]['name'] ?? '—', 'nick' => $info[$fw]['nick'] ?? null];
            $oppName    = $other ? (($info[$other]['nick'] ?? null) ?: ($info[$other]['name'] ?? '—')) : '—';
            $pens       = $pensText($final, $fw);
            $finalText  = 'Final: ' . $champion['name'] . ' ' . $scoreOf($final, $fw) . '–' . $scoreOf($final, $other) . ' ' . $oppName
                . ($pens ? " (pén. {$pens})" : '');
        }

        return [
            'drawn'      => $drawn,
            'n'          => $q->count(),
            'prize'      => $season->prize,
            'qualified'  => $q->map(fn ($r) => ['position' => (int) $r->position, 'name' => $r->player?->name ?? '—'])->values()->all(),
            'quarters'   => $quarters,
            'qwin'       => array_map(fn ($id) => $side($id), $qwin),
            'semis'      => $semis,
            'fin'        => $fin,
            'final'      => ['played' => (bool) $fw, 'pens' => $pensText($final, $f1)],
            'champion'   => $champion,
            'final_text' => $finalText,
        ];
    }
}
