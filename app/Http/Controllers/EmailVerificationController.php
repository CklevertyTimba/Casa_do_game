<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Models\User;
use App\Services\VerificationMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /** Página "confirma o teu email". */
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->email_verified_at) {
            return $this->home($request->user());
        }

        return view('auth.verify-email');
    }

    /** Reenvia o email de confirmação. */
    public function send(Request $request, VerificationMailer $mailer): RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return $this->home($user);
        }

        try {
            $mailer->send($user);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível enviar o email agora. Tenta de novo daqui a pouco.');
        }

        return back()->with('success', 'Enviámos um novo email de confirmação para ' . $user->email . '.');
    }

    /** O link do email (assinado) cai aqui. */
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        abort_unless(hash_equals(sha1($user->email), $hash), 403);

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if ($request->user()?->id === $user->id) {
            return $this->home($user)->with('success', 'Email confirmado! Já podes gerir a tua casa de jogo.');
        }

        return redirect()->route('login')->with('success', 'Email confirmado! Já podes entrar.');
    }

    private function home(User $user): RedirectResponse
    {
        $house = House::find($user->house_id);

        return $house
            ? redirect()->route('dashboard', ['house' => $house->slug])
            : redirect()->route('home');
    }
}
