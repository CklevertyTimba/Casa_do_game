<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Services\HouseDeletionService;
use App\Services\PlatformStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformAdminController extends Controller
{
    public function index(PlatformStatsService $stats): View
    {
        return view('platform.dashboard', $stats->overview());
    }

    /**
     * Dados para o painel se actualizar sozinho: devolve cada bloco da página já desenhado.
     * O painel pede isto de 10 em 10 segundos e só troca o que mudou.
     */
    public function live(PlatformStatsService $stats): JsonResponse
    {
        $data = $stats->overview();

        return response()->json([
            'blocks' => [
                'online' => view('platform.partials.online', $data)->render(),
                'kpis'   => view('platform.partials.kpis', $data)->render(),
                'charts' => view('platform.partials.charts', $data)->render(),
                'rows'   => view('platform.partials.rows', $data)->render(),
                'feeds'  => view('platform.partials.feeds', $data)->render(),
            ],
            'online_count' => $data['kpis']['online'],
            'houses_count' => $data['kpis']['houses'],
        ])->header('Cache-Control', 'no-store');
    }

    public function suspend(House $casa): RedirectResponse
    {
        if ($casa->users()->where('is_super', true)->exists()) {
            return back()->with('error', 'Não podes suspender uma casa que tem um administrador da plataforma.');
        }

        $casa->suspended_at = now();
        $casa->save();

        return back()->with('success', "A casa \"{$casa->name}\" foi suspensa.");
    }

    public function reactivate(House $casa): RedirectResponse
    {
        $casa->suspended_at = null;
        $casa->save();

        return back()->with('success', "A casa \"{$casa->name}\" foi reactivada.");
    }

    public function destroy(Request $request, House $casa, HouseDeletionService $deletion): RedirectResponse
    {
        if ($casa->users()->where('is_super', true)->exists()) {
            return back()->with('error', 'Não podes apagar uma casa que tem um administrador da plataforma.');
        }

        $request->validate([
            'confirm_slug' => ['required', 'in:' . $casa->slug],
        ], [
            'confirm_slug.required' => 'Escreve o endereço da casa para confirmares.',
            'confirm_slug.in'       => 'O endereço não coincide. Nada foi apagado.',
        ]);

        $name = $casa->name;
        $deletion->delete($casa);

        return redirect()->route('platform.houses')->with('success', "A casa \"{$name}\" e todos os seus dados foram apagados.");
    }
}
