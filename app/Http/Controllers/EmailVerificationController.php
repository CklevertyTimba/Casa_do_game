<?php

namespace App\Http\Controllers;
use Illuminate\Validation\Rule;
use App\Support\SafeMail;
use App\Support\Email;
use App\Rules\ValidEmail;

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

    /** Escreveste o email errado? Corrige-o enquanto ainda não está confirmado. */
    public function change(Request $request, VerificationMailer $mailer): RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at) {
            return redirect()->route('account.show');
        }

        $request->merge(['email' => Email::normalize($request->input('email'))]);

        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255', new ValidEmail(), Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
        ], [
            'email.required'                    => 'Escreve o email correcto.',
            'email.email'                       => 'O email não é válido.',
            'email.unique'                      => 'Já existe uma conta com este email.',
            'current_password.required'         => 'Escreve a tua palavra-passe para confirmares.',
            'current_password.current_password' => 'A palavra-passe está incorrecta.',
        ]);

        $user->forceFill(['email' => $data['email'], 'email_verified_at' => null, 'pending_email' => null])->save();

        if (! SafeMail::attempt(fn () => $mailer->send($user))) {
            return back()->with('error', 'Email corrigido, mas não conseguimos enviar o link agora. Usa "Reenviar email" daqui a pouco.');
        }

        return back()->with('success', 'Email corrigido. Enviámos um novo link para ' . $data['email'] . '.');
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
