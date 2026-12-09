<?php

namespace App\Http\Controllers;
use App\Rules\ValidEmail;

use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InviteAdminNotification;
use App\Services\InvitationService;
use App\Support\CurrentHouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __construct(private InvitationService $invitations)
    {
    }

    public function index(): View
    {
        $house = CurrentHouse::get();

        $members = User::where('house_id', $house->id)->orderBy('name')->get();

        $pending = Invitation::where('house_id', $house->id)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->get();

        return view('team.index', [
            'house'   => $house,
            'ownerId' => $house->ownerUserId(),
            'members' => $members,
            'pending' => $pending,
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        $house = CurrentHouse::get();

        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255', new ValidEmail()],
        ], [
            'email.required' => 'Escreve o email da pessoa que queres convidar.',
            'email.email'    => 'O email não é válido.',
        ]);

        $email = mb_strtolower(trim($data['email']));

        if (User::where('email', $email)->exists()) {
            return back()->withInput()->withErrors([
                'email' => 'Já existe uma conta com este email. Cada conta pertence a uma só casa de jogo.',
            ]);
        }

        [, $url] = $this->invitations->create($house, $email, $request->user());

        $emailSent = true;
        try {
            Notification::route('mail', $email)->notify(
                new InviteAdminNotification($house->name, $request->user()->name, $url)
            );
        } catch (\Throwable $e) {
            report($e);
            $emailSent = false;
        }

        return redirect()->route('team.index')
            ->with('success', $emailSent
                ? "Convite criado para {$email}. Enviámos-lhe um email."
                : "Convite criado para {$email}, mas não conseguimos enviar o email. Envia tu o link abaixo.")
            // O link só aparece agora: podes copiá-lo e enviá-lo, por exemplo, por WhatsApp.
            ->with('invite_link', $url);
    }

    public function revoke(int $invitation): RedirectResponse
    {
        $house = CurrentHouse::get();

        Invitation::where('house_id', $house->id)->findOrFail($invitation)->delete();

        return redirect()->route('team.index')->with('success', 'Convite cancelado.');
    }

    public function remove(Request $request, int $member): RedirectResponse
    {
        $house = CurrentHouse::get();

        $user = User::where('house_id', $house->id)->findOrFail($member);

        if ((int) $user->id === (int) $house->ownerUserId()) {
            return back()->with('error', 'O dono da casa não pode ser removido.');
        }

        // Cada conta pertence a uma só casa: remover da equipa apaga a conta.
        $user->delete();

        return redirect()->route('team.index')->with('success', "{$user->name} foi removido(a) da equipa.");
    }
}
