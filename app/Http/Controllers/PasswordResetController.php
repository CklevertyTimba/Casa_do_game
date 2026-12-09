<?php

namespace App\Http\Controllers;
use App\Notifications\PasswordChangedNotification;
use App\Support\SafeMail;

use App\Models\User;
use App\Notifications\PasswordResetCodeNotification;
use App\Rules\StrongPassword;
use App\Services\PasswordResetCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Repor a palavra-passe em 3 passos:
 *   1) escreve o email  ->  2) escreve o código de 6 números recebido por email  ->  3) escolhe a palavra-passe nova.
 * Nunca revela se um email tem conta ou não.
 */
class PasswordResetController extends Controller
{
    public function __construct(private PasswordResetCodeService $codes)
    {
    }

    /** Passo 1: pedir o código. */
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Escreve o teu email.',
            'email.email'    => 'O email não é válido.',
        ]);

        $email = mb_strtolower(trim($data['email']));

        $this->sendCode($email);
        $request->session()->put('pwd_reset_email', $email);

        return redirect()->route('password.code');
    }

    /** Passo 2: escrever o código. */
    public function code(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('pwd_reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        $sentAt   = (int) $request->session()->get('pwd_reset_sent_at', 0);
        $cooldown = max(0, PasswordResetCodeService::COOLDOWN_SECONDS - (time() - $sentAt));

        return view('auth.reset-code', [
            'maskedEmail' => $this->mask($email),
            'cooldown'    => $cooldown,
            'minutes'     => PasswordResetCodeService::TTL_MINUTES,
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get('pwd_reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        $sentAt    = (int) $request->session()->get('pwd_reset_sent_at', 0);
        $remaining = PasswordResetCodeService::COOLDOWN_SECONDS - (time() - $sentAt);

        if ($remaining > 0) {
            return back()->with('error', "Aguarda {$remaining} segundos para pedir um código novo.");
        }

        $this->sendCode($email);

        return back()->with('success', 'Enviámos um código novo.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get('pwd_reset_email');

        if (! $email) {
            return redirect()->route('password.request');
        }

        // Aceita "123 456" ou "123-456": só contam os números.
        $request->merge(['code' => preg_replace('/\D+/', '', (string) $request->input('code'))]);

        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Escreve o código.',
            'code.digits'   => 'O código tem 6 números.',
        ]);

        $result = $this->codes->verify($email, (string) $request->input('code'));

        if ($result === 'ok') {
            $request->session()->regenerate();
            $request->session()->put('pwd_reset_ok', ['email' => $email, 'until' => time() + 900]);

            return redirect()->route('password.new');
        }

        $messages = [
            'expired' => 'O código expirou. Pede um código novo.',
            'locked'  => 'Demasiadas tentativas. Pede um código novo.',
            'invalid' => 'Código inválido. Confirma os 6 números do email.',
        ];

        return back()->withErrors(['code' => $messages[$result] ?? $messages['invalid']]);
    }

    /** Passo 3: palavra-passe nova. */
    public function newPassword(Request $request): View|RedirectResponse
    {
        if (! $this->verifiedEmail($request)) {
            return redirect()->route('password.request')
                ->with('error', 'A recuperação expirou. Começa de novo.');
        }

        return view('auth.reset-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $email = $this->verifiedEmail($request);

        if (! $email) {
            return redirect()->route('password.request')
                ->with('error', 'A recuperação expirou. Começa de novo.');
        }

        $request->validate([
            'password' => ['required', 'string', new StrongPassword(), 'confirmed'],
        ], [
            'password.required'  => 'Escolhe uma palavra-passe.',
            'password.confirmed' => 'As duas palavras-passe não são iguais.',
        ]);

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->password          = Hash::make($request->input('password'));
            $user->remember_token    = Str::random(60);
            // Receber o código no email prova que o email é mesmo da pessoa.
            $user->email_verified_at = $user->email_verified_at ?? now();
            $user->save();

            SafeMail::attempt(fn () => Notification::route('mail', $user->email)->notify(new PasswordChangedNotification()));

            // Termina as sessões que já estivessem abertas com a palavra-passe antiga.
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        $request->session()->forget(['pwd_reset_ok', 'pwd_reset_email', 'pwd_reset_sent_at']);

        return redirect()->route('login')->with('success', 'Palavra-passe actualizada. Já podes entrar.');
    }

    // ------------------------------------------------------------------

    private function sendCode(string $email): void
    {
        session(['pwd_reset_sent_at' => time()]);

        $user = User::where('email', $email)->first();

        // A mesma resposta exista a conta ou não (não revela quem tem conta).
        if (! $user || $this->codes->cooldownRemaining($email) > 0) {
            return;
        }

        $code = $this->codes->issue($user);

        // Só no teu computador (APP_ENV=local) com MAIL_MAILER=log mostramos o código no ecrã.
        // Em produção NUNCA: quem pedisse a recuperação de uma conta alheia veria o código.
        if (config('mail.default') === 'log' && app()->environment('local')) {
            session()->flash('dev_code', $code);
        }

        try {
            Notification::route('mail', $user->email)->notify(
                new PasswordResetCodeNotification($code, PasswordResetCodeService::TTL_MINUTES)
            );
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function verifiedEmail(Request $request): ?string
    {
        $ok = $request->session()->get('pwd_reset_ok');

        return (is_array($ok) && (int) ($ok['until'] ?? 0) > time()) ? $ok['email'] : null;
    }

    private function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($name, 0, 2) . '•••@' . $domain;
    }
}
