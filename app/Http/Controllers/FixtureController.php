<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\Player;
use App\Models\Season;
use App\Services\PlayoffService;
use App\Services\StandingsService;
use App\Support\CurrentHouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FixtureController extends Controller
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

        $fixtures = $season
            ? $season->fixtures()
                ->with(['homePlayer', 'awayPlayer'])
                ->orderByRaw('round IS NULL')
                ->orderBy('round')
                ->orderBy('id')
                ->get()
            : collect();

        return view('fixtures.index', compact('seasons', 'season', 'fixtures'));
    }

    public function create(): View
    {
        CurrentHouse::get()?->ensureCpuPlayer();

        return view('fixtures.create', [
            'fixture' => new Fixture(['season_id' => Season::current()?->id]),
            'seasons' => Season::whereNull('closed_at')->whereNull('regular_ended_at')->orderByDesc('id')->get(),
            'players' => Player::active()->orderBy('is_cpu')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->withStatus($this->validated($request, creating: true));

        $season = Season::findOrFail($data['season_id']);
        if ($season->isClosed()) {
            return $this->closedSeasonResponse($season);
        }

        if ($season->regular_ended_at) {
            return $this->frozenResponse($season);
        }

        $fixture = Fixture::create($data);
        $this->standings->recalculate($fixture->season);

        return redirect()->route('fixtures.index', ['season' => $fixture->season_id])
            ->with('success', 'Jogo guardado com sucesso.');
    }

    public function edit(Fixture $fixture): View|RedirectResponse
    {
        if ($fixture->season->isClosed()) {
            return $this->closedSeasonResponse($fixture->season);
        }

        if ($fixture->stage === Fixture::STAGE_REGULAR && $fixture->season->regular_ended_at) {
            return $this->frozenResponse($fixture->season);
        }

        if ($fixture->isKnockout()) {
            if ($this->playoffs->isLocked($fixture)) {
                return redirect()->route('standings.index', ['season' => $fixture->season_id])
                    ->with('error', 'Não dá para alterar este resultado: a fase seguinte já foi jogada.');
            }

            $hint = $this->playoffs->penHint($fixture);

            if ($hint['blocked']) {
                return redirect()->route('fixtures.index', ['season' => $fixture->season_id])->with('error', $hint['blocked']);
            }

            return view('fixtures.edit-knockout', [
                'fixture' => $fixture->load(['season', 'homePlayer', 'awayPlayer']),
                'hint'    => $hint,
            ]);
        }

        return view('fixtures.edit', [
            'fixture' => $fixture->load('season'),
            // Jogadores activos + os dois deste jogo (mesmo que entretanto tenham sido desactivados ou apagados)
            'players' => Player::withTrashed()
                ->where(function ($query) use ($fixture) {
                    $query->where(fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'))
                        ->orWhereIn('id', [$fixture->home_player_id, $fixture->away_player_id]);
                })
                ->orderBy('is_cpu')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, Fixture $fixture): RedirectResponse
    {
        if ($fixture->season->isClosed()) {
            return $this->closedSeasonResponse($fixture->season);
        }

        if ($fixture->stage === Fixture::STAGE_REGULAR && $fixture->season->regular_ended_at) {
            return $this->frozenResponse($fixture->season);
        }

        if ($fixture->isKnockout()) {
            return $this->updateKnockout($request, $fixture);
        }

        $data = $this->withStatus(
            $this->validated($request, false, [$fixture->home_player_id, $fixture->away_player_id]),
            $fixture
        );

        $fixture->update($data);
        $this->standings->recalculate($fixture->season);

        return redirect()->route('fixtures.index', ['season' => $fixture->season_id])
            ->with('success', 'Jogo actualizado com sucesso.');
    }

    public function destroy(Fixture $fixture): RedirectResponse
    {
        $season = $fixture->season;

        if ($fixture->isKnockout()) {
            return redirect()->route('fixtures.index', ['season' => $season->id])
                ->with('error', 'Os jogos do mata-mata não se apagam. Refaz o sorteio ou cancela o mata-mata na Classificação.');
        }

        if ($season->isClosed()) {
            return $this->closedSeasonResponse($season);
        }

        if ($fixture->stage === Fixture::STAGE_REGULAR && $season->regular_ended_at) {
            return $this->frozenResponse($season);
        }

        $fixture->delete();
        $this->standings->recalculate($season);

        return redirect()->route('fixtures.index', ['season' => $season->id])
            ->with('success', 'Jogo apagado.');
    }

    /** Resultado de um jogo do mata-mata (pénaltis quando é preciso um vencedor). */
    private function updateKnockout(Request $request, Fixture $fixture): RedirectResponse
    {
        $season = $fixture->season;
        $back   = redirect()->route('standings.index', ['season' => $season->id]);

        if ($season->isClosed()) {
            return $this->closedSeasonResponse($season);
        }

        if ($this->playoffs->isLocked($fixture)) {
            return $back->with('error', 'Não dá para alterar este resultado: a fase seguinte já foi jogada.');
        }

        $hint = $this->playoffs->penHint($fixture);

        if ($hint['blocked']) {
            return $back->with('error', $hint['blocked']);
        }

        $data = $request->validate([
            'home_score' => ['required', 'integer', 'min:0', 'max:99'],
            'away_score' => ['required', 'integer', 'min:0', 'max:99'],
            'home_pens'  => ['nullable', 'integer', 'min:0', 'max:99'],
            'away_pens'  => ['nullable', 'integer', 'min:0', 'max:99'],
        ], [
            'home_score.required' => 'Escreve os golos dos dois jogadores.',
            'away_score.required' => 'Escreve os golos dos dois jogadores.',
        ]);

        if ($this->playoffs->pensNeeded($fixture, (int) $data['home_score'], (int) $data['away_score'])) {
            $homePens = $data['home_pens'] ?? null;
            $awayPens = $data['away_pens'] ?? null;

            if ($homePens === null || $awayPens === null || (int) $homePens === (int) $awayPens) {
                return back()->withInput()->withErrors([
                    'home_pens' => $fixture->stage === Fixture::STAGE_SEMI
                        ? 'Os pontos das duas rodadas ficam iguais: regista os pénaltis (tem de haver um vencedor).'
                        : 'Empate no mata-mata: regista os pénaltis (tem de haver um vencedor).',
                ]);
            }
        } else {
            $data['home_pens'] = null;
            $data['away_pens'] = null;
        }

        $fixture->update([
            'home_score' => $data['home_score'],
            'away_score' => $data['away_score'],
            'home_pens'  => $data['home_pens'] ?? null,
            'away_pens'  => $data['away_pens'] ?? null,
            'status'     => Fixture::STATUS_PLAYED,
            'played_at'  => $fixture->played_at ?? now(),
        ]);

        $this->playoffs->advance($season);
        $season->refresh();

        if ($season->isClosed()) {
            return $back->with('success', 'Final registada! A temporada encerrou e já tem campeão.');
        }

        // Corrigir a rodada 1 depois de a rodada 2 estar jogada pode deixar os pontos iguais sem pénaltis.
        if ($fixture->stage === Fixture::STAGE_SEMI) {
            $tie = $this->playoffs->tieResult($season->fixtures()->where('stage', Fixture::STAGE_SEMI)->where('slot', $fixture->slot)->get());

            if ($tie['played'] === 2 && ! $tie['winner']) {
                return $back->with('error', 'Os pontos das duas rodadas ficaram iguais: abre a rodada 2 desta semi-final e regista os pénaltis.');
            }
        }

        return $back->with('success', 'Resultado guardado.');
    }

    private function frozenResponse(Season $season): RedirectResponse
    {
        return redirect()->route('fixtures.index', ['season' => $season->id])
            ->with('error', "A fase regular da temporada \"{$season->name}\" já terminou: a tabela está fechada. Reabre a fase regular na Classificação para alterar jogos.");
    }

    private function closedSeasonResponse(Season $season): RedirectResponse
    {
        return redirect()->route('fixtures.index', ['season' => $season->id])
            ->with('error', "A temporada \"{$season->name}\" está encerrada. Reabre-a em Temporadas para alterar jogos.");
    }

    private function validated(Request $request, bool $creating = false, array $keepIds = []): array
    {
        $houseId = CurrentHouse::id();

        // Só jogadores desta casa que não foram apagados. Num jogo que já existe, os dois jogadores
        // actuais continuam válidos (mesmo apagados), para se poder corrigir o resultado.
        $playerExists = fn () => Rule::exists('players', 'id')->where(function ($query) use ($houseId, $keepIds) {
            $query->where('house_id', $houseId)
                ->where(function ($q) use ($keepIds) {
                    $q->whereNull('deleted_at')->orWhereIn('id', $keepIds);
                });
        });

        $rules = [
            'home_player_id' => ['required', $playerExists()],
            'away_player_id' => ['required', $playerExists(), 'different:home_player_id'],
            'round'          => ['nullable', 'integer', 'min:1', 'max:999'],
            'home_score'     => ['nullable', 'integer', 'min:0', 'max:99', 'required_with:away_score'],
            'away_score'     => ['nullable', 'integer', 'min:0', 'max:99', 'required_with:home_score'],
        ];

        if ($creating) {
            $rules['season_id'] = ['required', Rule::exists('seasons', 'id')->where('house_id', $houseId)];
        }

        return $request->validate($rules, [
            'home_player_id.required'     => 'Escolhe o jogador da casa.',
            'away_player_id.required'     => 'Escolhe o jogador de fora.',
            'away_player_id.different'    => 'Os dois jogadores têm de ser diferentes.',
            'home_score.required_with'    => 'Preenche os golos dos dois jogadores (ou deixa ambos vazios).',
            'away_score.required_with'    => 'Preenche os golos dos dois jogadores (ou deixa ambos vazios).',
            'season_id.required'          => 'Escolhe a temporada.',
        ]);
    }

    /**
     * Se os dois resultados estão preenchidos o jogo é "realizado",
     * caso contrário fica "agendado".
     */
    private function withStatus(array $data, ?Fixture $existing = null): array
    {
        $data['home_score'] = $data['home_score'] ?? null;
        $data['away_score'] = $data['away_score'] ?? null;

        $hasResult = $data['home_score'] !== null && $data['away_score'] !== null;

        $data['status']    = $hasResult ? Fixture::STATUS_PLAYED : Fixture::STATUS_SCHEDULED;
        $data['played_at'] = $hasResult ? ($existing?->played_at ?? now()) : null;

        return $data;
    }
}
