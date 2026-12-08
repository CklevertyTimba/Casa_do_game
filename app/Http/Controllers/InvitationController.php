<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\InvitationService;
use App\Rules\StrongPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(private InvitationService $invitations)
    {
    }

    public function show(string $token): View|RedirectResponse
    {
        $invitation = $this->invitations->find($token);

        if (! $invitation) {
            return $this->invalid();
        }

        return view('auth.accept-invitation', [
            'invitation' => $invitation,
            'house'      => $invitation->house,
            'token'      => $token,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->invitations->find($token);

        if (! $invitation) {
            return $this->invalid();
        }

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', new StrongPassword(), 'confirmed'],
        ], [
            'name.required'      => 'Escreve o teu nome.',
            'password.required'  => 'Escolhe uma palavra-passe.',
            'password.min'       => 'A palavra-passe tem de ter pelo menos 8 caracteres.',
            'password.confirmed' => 'As duas palavras-passe não são iguais.',
        ]);

        if (User::where('email', $invitation->email)->exists()) {
            return redirect()->route('login')
                ->with('error', 'Já existe uma conta com este email. Entra com ela ou pede outro convite para um email diferente.');
        }

        $house = $invitation->house;

        $user = DB::transaction(function () use ($invitation, $house, $data) {
            $user = new User([
                'name'     => $data['name'],
                'email'    => $invitation->email,
                'password' => Hash::make($data['password']),
            ]);
            $user->house_id = $house->id;
            // O convite chegou ao email da pessoa: considera-se confirmado.
            $user->email_verified_at = now();
            $user->save();

            $invitation->update(['accepted_at' => now()]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard', ['house' => $house->slug])
            ->with('success', "Bem-vindo(a)! Já podes gerir a casa de jogo \"{$house->name}\".");
    }

    private function invalid(): RedirectResponse
    {
        return redirect()->route('login')
            ->with('error', 'Este convite é inválido ou expirou. Pede um novo ao dono da casa de jogo.');
    }
}
