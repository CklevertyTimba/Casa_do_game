<?php

namespace App\Http\Controllers;

use App\Models\Season;
use App\Services\AwardService;
use App\Services\PlayoffService;
use App\Services\SeasonArchiveService;
use App\Services\StandingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SeasonController extends Controller
{
    public function index(): View
    {
        $seasons = Season::withCount('fixtures')
            ->with('awards.player')
            ->orderByDesc('id')
            ->get();

        return view('seasons.index', compact('seasons'));
    }

    public function create(): View
    {
        return view('seasons.create', ['season' => new Season()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        // A primeira temporada criada fica logo como principal. As seguintes não mexem nas que já estão em curso.
        $data['is_active'] = Season::count() === 0;

        Season::create($data);

        return redirect()->route('seasons.index')
            ->with('success', 'Temporada criada com sucesso.');
    }

    /**
     * Resumo da temporada: prémios e classificação final.
     */
    public function show(Season $season, StandingsService $standings): View
    {
        $table = $standings->table($season);

        return view('seasons.show', [
            'season'   => $season,
            'awards'   => $season->awards()->with('player')->orderBy('id')->get(),
            'table'    => $table,
            'byPlayer' => $table->keyBy('player_id'),
        ]);
    }

    public function edit(Season $season): View
    {
        return view('seasons.edit', compact('season'));
    }

    public function update(Request $request, Season $season): RedirectResponse
    {
        $data = $this->validated($request);

        // Depois de a fase regular terminar já não se liga nem desliga o mata-mata.
        if ($season->regular_ended_at) {
            unset($data['playoffs_enabled']);
        }

        $season->update($data);

        return redirect()->route('seasons.index')
            ->with('success', 'Temporada actualizada com sucesso.');
    }

    /**
     * Só uma temporada é a "principal" (a que aparece por defeito no Início e na TV),
     * mas podem estar várias temporadas em curso ao mesmo tempo.
     */
    public function activate(Season $season): RedirectResponse
    {
        DB::transaction(function () use ($season) {
            Season::where('is_active', true)->update(['is_active' => false]);
            $season->update(['is_active' => true]);
        });

        return redirect()->route('seasons.index')
            ->with('success', "A temporada \"{$season->name}\" é agora a principal. As outras temporadas em curso continuam a decorrer.");
    }

    /**
     * Encerra a temporada: recalcula a tabela, atribui os prémios e bloqueia os jogos.
     */
    public function close(Season $season, StandingsService $standings, AwardService $awards, SeasonArchiveService $archive): RedirectResponse
    {
        if ($season->isClosed()) {
            return back()->with('error', 'Esta temporada já está encerrada.');
        }

        if ($season->playoffs_enabled) {
            return back()->with('error', 'Esta temporada tem mata-mata: encerra sozinha depois da final. Se não queres mata-mata, cancela-o na Classificação.');
        }

        $pending = $season->fixtures()->scheduled()->count();
        if ($pending > 0) {
            return back()->with('error', "Ainda há {$pending} jogo(s) por disputar. Lança os resultados ou apaga esses jogos antes de encerrar.");
        }

        if (! $season->fixtures()->played()->exists()) {
            return back()->with('error', 'Não há jogos realizados nesta temporada, por isso não há prémios para atribuir.');
        }

        DB::transaction(function () use ($season, $standings, $awards, $archive) {
            $standings->recalculate($season);
            $awards->generate($season);
            $archive->archive($season); // guarda foto, nome, equipa e logo de cada jogador
            $season->update(['closed_at' => now()]);
        });

        return redirect()->route('seasons.show', $season)
            ->with('success', "Temporada \"{$season->name}\" encerrada. Os prémios foram atribuídos!");
    }

    /**
     * Reabre a temporada (apaga os prémios) para permitir corrigir jogos.
     */
    public function reopen(Season $season, SeasonArchiveService $archive): RedirectResponse
    {
        DB::transaction(function () use ($season) {
            $season->awards()->delete();
            $season->update(['closed_at' => null]);
        });

        $archive->clear($season);

        return redirect()->route('seasons.index')
            ->with('success', "A temporada \"{$season->name}\" foi reaberta e os prémios foram removidos.");
    }

    /** Termina a fase regular: fecha a tabela e reserva o 1.º (final) e o 2.º ao 5.º (mata-mata). */
    public function endRegular(Request $request, Season $season, PlayoffService $playoffs): RedirectResponse
    {
        $back = redirect()->route('standings.index', ['season' => $season->id]);

        if (! $season->playoffs_enabled || $season->isClosed() || $season->regular_ended_at) {
            return $back->with('error', 'Esta temporada não tem uma fase regular a decorrer com mata-mata.');
        }

        $pending = $playoffs->pendingRegular($season);

        if ($pending > 0 && ! $request->boolean('cancel_pending')) {
            return $back->with('error', "Ainda faltam {$pending} jogo(s) da fase regular.");
        }

        $cancelled = $playoffs->endRegular($season, $pending > 0);

        $message = 'Fase regular terminada. A tabela está fechada e os qualificados ficaram reservados.';
        if ($cancelled > 0) {
            $message .= " Foram cancelados {$cancelled} jogo(s) por jogar.";
        }

        return $back->with('success', $message);
    }

    public function reopenRegular(Season $season, PlayoffService $playoffs): RedirectResponse
    {
        $back = redirect()->route('standings.index', ['season' => $season->id]);

        if (! $season->regular_ended_at || $season->isClosed()) {
            return $back->with('error', 'A fase regular não está terminada.');
        }

        if ($season->playoffs_drawn_at) {
            return $back->with('error', 'O mata-mata já foi sorteado: não se pode reabrir a fase regular. Cancela primeiro o mata-mata.');
        }

        $playoffs->reopenRegular($season);

        return $back->with('success', 'Fase regular reaberta. Já podes alterar jogos e resultados.');
    }

    public function drawPlayoffs(Season $season, PlayoffService $playoffs): RedirectResponse
    {
        $back = redirect()->route('standings.index', ['season' => $season->id]);

        if (! $season->playoffs_enabled || ! $season->regular_ended_at || $season->playoffs_drawn_at || $season->isClosed()) {
            return $back->with('error', 'Não é possível sortear o mata-mata neste momento.');
        }

        if ($season->qualifiers()->count() < PlayoffService::MIN_PLAYERS) {
            return $back->with('error', 'O mata-mata precisa de pelo menos 4 jogadores qualificados. Cancela o mata-mata para encerrar a temporada.');
        }

        $playoffs->draw($season);

        return $back->with('success', 'Mata-mata sorteado! Os jogos dos quartos de final já estão criados em Jogos.');
    }

    public function redrawPlayoffs(Season $season, PlayoffService $playoffs): RedirectResponse
    {
        $back = redirect()->route('standings.index', ['season' => $season->id]);

        if (! $playoffs->canRedraw($season)) {
            return $back->with('error', 'Já não é possível refazer o sorteio: já há jogos do mata-mata com resultado.');
        }

        $playoffs->draw($season, true);

        return $back->with('success', 'Sorteio refeito. Fica registado que foi refeito.');
    }

    public function cancelPlayoffs(Season $season, PlayoffService $playoffs): RedirectResponse
    {
        $back = redirect()->route('standings.index', ['season' => $season->id]);

        if (! $season->playoffs_enabled || $season->isClosed()) {
            return $back->with('error', 'Não há mata-mata para cancelar.');
        }

        $playoffs->cancel($season);

        return $back->with('success', 'Mata-mata cancelado. A temporada voltou ao modo normal e já a podes encerrar à mão.');
    }

    public function destroy(Season $season): RedirectResponse
    {
        if ($season->fixtures()->exists() || $season->awards()->exists()) {
            return redirect()->route('seasons.index')
                ->with('error', "A temporada \"{$season->name}\" já tem jogos ou prémios registados e não pode ser apagada.");
        }

        $season->delete();

        return redirect()->route('seasons.index')
            ->with('success', 'Temporada apagada.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'starts_at' => ['nullable', 'date'],
            'ends_at'   => ['nullable', 'date', 'after_or_equal:starts_at'],
            'prize'     => ['nullable', 'string', 'max:120'],
        ], [
            'name.required'          => 'O nome da temporada é obrigatório.',
            'starts_at.date'         => 'A data de início não é válida.',
            'ends_at.date'           => 'A data de fim não é válida.',
            'ends_at.after_or_equal' => 'A data de fim não pode ser anterior à data de início.',
            'prize.max'              => 'O prémio não pode ter mais de 120 caracteres.',
        ]);

        $data['playoffs_enabled'] = $request->boolean('playoffs_enabled');
        $data['prize']            = filled($data['prize'] ?? null) ? trim($data['prize']) : null;

        return $data;
    }
}
