<?php

namespace App\Http\Controllers;

use App\Models\House;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Já não existe uma página pública com a lista de casas.
 * O endereço "/" só encaminha cada pessoa para o sítio certo.
 */
class PlatformController extends Controller
{
    public function home(): View|RedirectResponse
    {
        $user = auth()->user();

        // Visitante: entrar.
        if (! $user) {
            return redirect()->route('login');
        }

        // Administrador da plataforma: o dashboard da plataforma.
        if ($user->is_super) {
            return redirect()->route('platform.houses');
        }

        // Dono ou administrador de uma casa: a sua casa.
        $house = House::find($user->house_id);

        if ($house) {
            return redirect()->route('dashboard', ['house' => $house->slug]);
        }

        return view('platform.no-house');
    }
}
