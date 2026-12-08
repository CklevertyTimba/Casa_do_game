<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\Season;
use Illuminate\Support\Facades\DB;

/**
 * Fase regular -> sorteio -> mata-mata -> final -> temporada encerrada.
 *
 *  - 1.º lugar vai directo à final; o 2.º ao 5.º disputam o mata-mata.
 *  - Rodada 1: dois jogos sorteados entre o 2.º e o 5.º.  Meia-final: os dois vencedores.
 *  - Final: 1.º lugar x vencedor da meia-final. Depois da final a temporada encerra sozinha.
 *  - Com menos jogadores a estrutura encolhe (ver draw()).
 *  - Os jogos de cada rodada só são criados quando a anterior acaba.
 */
class PlayoffService
{
    public const DIRECT_TO_FINAL = 1;
    public const KNOCKOUT_SLOTS  = 4;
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
        $table = $this->standings->table($season)->take(self::DIRECT_TO_FINAL + self::KNOCKOUT_SLOTS);

        $season->qualifiers()->delete();

        foreach ($table as $row) {
            $season->qualifiers()->create([
                'player_id' => $row->player_id,
                'position'  => $row->position,
                'role'      => $row->position === 1 ? 'final' : 'knockout',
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
     * Sorteia o mata-mata.
     *  - 4 jogadores (2.º a 5.º): sorteio ao acaso de 2 jogos.
     *  - 3 jogadores: o 2.º fica isento, jogam 3.º x 4.º.   - 2 jogadores: meia-final 2.º x 3.º.
     *  - 1 jogador: final directa 1.º x 2.º.
     */
    public function draw(Season $season, bool $redraw = false): void
    {
        DB::transaction(function () use ($season, $redraw) {
            if ($redraw) {
                $season->fixtures()->where('stage', '!=', Fixture::STAGE_REGULAR)->delete();
            }

            $qualifiers = $season->qualifiers()->get();
            $finalist   = $qualifiers->firstWhere('role', 'final');
            $order      = $qualifiers->where('role', 'knockout')->sortBy('position')->pluck('player_id')
                ->map(fn ($id) => (int) $id)->values()->all();
            $k = count($order);

            if ($k === 4) {
                $order = $this->shuffle($order);
                $this->make($season, Fixture::STAGE_R1, $order[0], $order[1], 1);
                $this->make($season, Fixture::STAGE_R1, $order[2], $order[3], 1);
            } elseif ($k === 3) {
                $this->make($season, Fixture::STAGE_R1, $order[1], $order[2], 1);
            } elseif ($k === 2) {
                $this->make($season, Fixture::STAGE_SEMI, $order[0], $order[1], 2);
            } elseif ($k === 1 && $finalist) {
                $this->make($season, Fixture::STAGE_FINAL, (int) $finalist->player_id, $order[0], 3);
            }

            $log   = $season->playoff_draw ?? [];
            $log[] = ['at' => now()->toIso8601String(), 'redraw' => $redraw, 'order' => $order];

            $season->update(['playoffs_drawn_at' => now(), 'playoff_draw' => $log]);
        });

        $this->advance($season->refresh());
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

    /** Cria a meia-final e a final quando já se sabe quem joga, e encerra a temporada depois da final. */
    public function advance(Season $season): void
    {
        for ($i = 0; $i < 6; $i++) {
            if (! DB::transaction(fn () => $this->step($season))) {
                break;
            }
        }

        $this->closeIfFinished($season);
    }

    private function step(Season $season): bool
    {
        $qualifiers = $season->qualifiers()->get();
        $finalist   = $qualifiers->firstWhere('role', 'final');
        $ko         = $qualifiers->where('role', 'knockout')->sortBy('position')->values();
        $k          = $ko->count();

        $fx    = $season->fixtures()->where('stage', '!=', Fixture::STAGE_REGULAR)->orderBy('id')->get()->groupBy('stage');
        $r1    = $fx->get(Fixture::STAGE_R1, collect())->values();
        $semi  = $fx->get(Fixture::STAGE_SEMI, collect())->first();
        $final = $fx->get(Fixture::STAGE_FINAL, collect())->first();

        $changed = false;

        if ($k >= 3 && $r1->isNotEmpty() && $r1->every(fn (Fixture $f) => $f->winnerId())) {
            $w    = $r1->map(fn (Fixture $f) => $f->winnerId())->values();
            $pair = $k === 4 ? [$w[0], $w[1]] : [(int) $ko[0]->player_id, $w[0]];

            $changed = $this->ensure($season, Fixture::STAGE_SEMI, $semi, $pair[0], $pair[1], 2) || $changed;
        }

        if ($finalist && $semi && $semi->winnerId()) {
            $changed = $this->ensure($season, Fixture::STAGE_FINAL, $final, (int) $finalist->player_id, $semi->winnerId(), 3) || $changed;
        }

        return $changed;
    }

    /** Garante que o jogo existe com estes dois jogadores (refaz-o se mudaram e ainda não foi jogado). */
    private function ensure(Season $season, string $stage, ?Fixture $existing, int $home, int $away, int $round): bool
    {
        if ($existing) {
            $same = (int) $existing->home_player_id === $home && (int) $existing->away_player_id === $away;

            if ($same || $existing->isPlayed()) {
                return false;
            }

            $existing->delete();
        }

        $this->make($season, $stage, $home, $away, $round);

        return true;
    }

    private function make(Season $season, string $stage, int $home, int $away, int $round): Fixture
    {
        $fixture = Fixture::create([
            'season_id'      => $season->id,
            'home_player_id' => $home,
            'away_player_id' => $away,
            'stage'          => $stage,
            'round'          => $round,
            'status'         => Fixture::STATUS_SCHEDULED,
        ]);

        $this->walkoverIfNeeded($fixture, $season);

        return $fixture;
    }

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

    /** Que ecrã a TV mostra: bracket | final | champion | null (a classificação normal). */
    public function tvScreen(Season $season): ?string
    {
        if (! $season->playoffs_enabled || ! $season->playoffs_drawn_at) {
            return null;
        }

        $final = $season->fixtures()->where('stage', Fixture::STAGE_FINAL)->first();

        if ($final && $final->winnerId()) {
            $at = $final->played_at ?? $season->closed_at;

            // O campeão fica no ecrã durante um tempo e depois a TV volta à classificação.
            return ($at && $at->gt(now()->subMinutes(self::CHAMPION_SCREEN_MINUTES))) ? 'champion' : null;
        }

        return $final ? 'final' : 'bracket';
    }

    /** Os 4 jogadores pela ordem em que saíram no último sorteio (para a TV os revelar). */
    public function drawOrder(Season $season): array
    {
        $log  = $season->playoff_draw ?? [];
        $last = end($log) ?: null;

        if (! $last || empty($last['order'])) {
            return [];
        }

        $q = $season->qualifiers()->with('player')->get()->keyBy('player_id');

        return collect($last['order'])->map(function ($id) use ($q) {
            $row = $q->get($id);

            return ['name' => $row?->player?->name ?? '—', 'seed' => (int) ($row->position ?? 0)];
        })->values()->all();
    }

    // ------------------------------------------------------------------ diagrama

    /** Dados do diagrama (Classificação e, mais tarde, TV). */
    public function bracket(Season $season): array
    {
        $q    = $season->qualifiers()->with('player')->get();
        $info = [];

        foreach ($q as $row) {
            $info[(int) $row->player_id] = ['name' => $row->player?->name ?? '—', 'seed' => (int) $row->position];
        }

        $finalist = $q->firstWhere('role', 'final');
        $ko       = $q->where('role', 'knockout')->sortBy('position')->values();
        $k        = $ko->count();
        $drawn    = $season->playoffs_drawn_at !== null;

        $fx      = $season->fixtures()->where('stage', '!=', Fixture::STAGE_REGULAR)
            ->with(['homePlayer', 'awayPlayer'])->orderBy('id')->get()->groupBy('stage');
        $r1      = $fx->get(Fixture::STAGE_R1, collect())->values();
        $semi    = $fx->get(Fixture::STAGE_SEMI, collect())->first();
        $finalFx = $fx->get(Fixture::STAGE_FINAL, collect())->first();

        $side = function (?Fixture $f, string $which, ?int $hint, string $tbd) use ($info): array {
            $pid    = $f ? (int) ($which === 'home' ? $f->home_player_id : $f->away_player_id) : $hint;
            $winner = $f?->winnerId();
            $fallback = $which === 'home' ? $f?->homePlayer?->name : $f?->awayPlayer?->name;

            return [
                'name'  => $pid ? ($info[$pid]['name'] ?? $fallback ?? '—') : $tbd,
                'seed'  => $pid ? ($info[$pid]['seed'] ?? null) : null,
                'score' => ($f && $f->isPlayed()) ? ($which === 'home' ? $f->home_score : $f->away_score) : null,
                'win'   => $winner ? $winner === $pid : null,
                'tbd'   => $pid === null,
            ];
        };

        $match = function (?Fixture $f, string $label, ?int $home, string $homeTbd, ?int $away, string $awayTbd) use ($side): array {
            return [
                'label' => $label,
                'home'  => $side($f, 'home', $home, $homeTbd),
                'away'  => $side($f, 'away', $away, $awayTbd),
                'pens'  => ($f && $f->home_pens !== null) ? "{$f->home_pens}–{$f->away_pens}" : null,
            ];
        };

        $winnerOf = fn (?Fixture $f) => $f?->winnerId();
        $rounds   = [];

        if ($drawn) {
            if ($k >= 3) {
                $games = [];
                foreach ($r1 as $i => $f) {
                    $games[] = $match($f, 'Jogo ' . ($i + 1), null, '', null, '');
                }
                $rounds[] = ['key' => 'r1', 'title' => 'Rodada 1', 'matches' => $games];
            }

            if ($k >= 2) {
                if ($k === 4) {
                    $m = $match($semi, 'Meia-final', $winnerOf($r1->get(0)), 'Vencedor Jogo 1', $winnerOf($r1->get(1)), 'Vencedor Jogo 2');
                } elseif ($k === 3) {
                    $m = $match($semi, 'Meia-final', (int) $ko[0]->player_id, '', $winnerOf($r1->get(0)), 'Vencedor Jogo 1');
                } else {
                    $m = $match($semi, 'Meia-final', (int) $ko[0]->player_id, '', (int) $ko[1]->player_id, '');
                }
                $rounds[] = ['key' => 'semi', 'title' => 'Meia-final', 'matches' => [$m]];
            }

            $awayHint = $k >= 2 ? $winnerOf($semi) : ($k === 1 ? (int) $ko[0]->player_id : null);
            $rounds[] = [
                'key'     => 'final',
                'title'   => 'Final',
                'matches' => [$match($finalFx, 'Final', $finalist ? (int) $finalist->player_id : null, '', $awayHint, 'Vencedor da meia-final')],
            ];
        }

        $championId = $finalFx?->winnerId();

        return [
            'drawn'     => $drawn,
            'k'         => $k,
            'prize'     => $season->prize,
            'qualified' => $q->map(fn ($r) => ['position' => (int) $r->position, 'name' => $r->player?->name ?? '—', 'role' => $r->role])->values()->all(),
            'rounds'    => $rounds,
            'champion'  => $championId ? ($info[$championId]['name'] ?? '—') : null,
        ];
    }
}
