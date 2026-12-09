<?php

namespace App\Http\Controllers;

use App\Models\Season;
use App\Support\CurrentHouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HouseSettingsController extends Controller
{
    public function edit(): View
    {
        return view('house.edit', [
            'house'         => CurrentHouse::get(),
            'seasons'       => Season::orderByDesc('id')->get(['id', 'name', 'closed_at']),
            'currentSeason' => Season::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $house = CurrentHouse::get();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'whatsapp_url' => ['nullable', 'string', 'max:255', function ($attribute, $value, $fail) {
                $host   = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                $scheme = strtolower((string) parse_url((string) $value, PHP_URL_SCHEME));

                if ($scheme !== 'https' || ! in_array($host, ['chat.whatsapp.com', 'wa.me', 'whatsapp.com', 'www.whatsapp.com'], true)) {
                    $fail('Escreve o link de convite do WhatsApp (começa por https://chat.whatsapp.com/).');
                }
            }],
        ], [
            'name.required' => 'O nome da casa é obrigatório.',
            'name.min'      => 'O nome da casa tem de ter pelo menos 3 letras.',
        ]);

        // O endereço (slug) NÃO muda, para os links já partilhados continuarem a funcionar.
        $house->update(['name' => $data['name'], 'whatsapp_url' => $data['whatsapp_url'] ?? null]);

        return redirect()->route('house.edit')->with('success', 'Definições guardadas.');
    }
}
