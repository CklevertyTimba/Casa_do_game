<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\ConfirmNewEmailNotification;
use App\Notifications\EmailChangeRequestedNotification;
use App\Notifications\PasswordChangedNotification;
use App\Rules\StrongPassword;
use App\Rules\ValidEmail;
use App\Support\Email;
use App\Support\SafeMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.show', ['user' => $request->user()]);
    }

    /** Pede para mudar de email: só muda depois de o NOVO email ser confirmado. */
    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => Email::normalize($request->input('email'))]);

        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255', new ValidEmail(), function ($attribute, $value, $fail) use ($user) {
                if ($value === Email::normalize($user->email)) {
                    $fail('Este já é o teu email.');
                } elseif (User::where('id', '!=', $user->id)->where(fn ($q) => $q->where('email', $value)->orWhere('pending_email', $value))->exists()) {
                    $fail('Já existe uma conta com este email.');
                }
            }],
            'current_password' => ['required', 'current_password'],
        ], [
            'email.required'            => 'Escreve o novo email.',
            'email.email'               => 'O email não é válido.',
            'current_password.required' => 'Escreve a tua palavra-passe para confirmares.',
            'current_password.current_password' => 'A palavra-passe está incorrecta.',
        ]);

        $user->forceFill(['pending_email' => $data['email']])->save();

        $url = URL::temporarySignedRoute('account.email.confirm', now()->addHours(24), [
            'id'   => $user->id,
            'hash' => sha1($data['email']),
        ]);

        if (config('mail.default') === 'log' && app()->environment('local')) {
            session()->flash('dev_link', $url);
        }

        $sent = SafeMail::attempt(function () use ($user, $data, $url) {
            Notification::route('mail', $data['email'])->notify(new ConfirmNewEmailNotification($url));
            Notification::route('mail', $user->email)->notify(new EmailChangeRequestedNotification(Email::mask($data['email'])));
        });

        if (! $sent) {
            return back()->with('error', 'Não conseguimos enviar o email agora. Tenta de novo daqui a pouco.');
        }

        return back()->with('success', "Enviámos um link para {$data['email']}. O teu email só muda depois de o abrires.");
    }

    /** O link (assinado) que chega ao NOVO email. */
    public function confirmEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $user    = User::findOrFail($id);
        $pending = $user->pending_email;

        abort_unless($pending && hash_equals(sha1($pending), $hash), 403);

        $back = $request->user() ? redirect()->route('account.show') : redirect()->route('login');

        if (User::where('id', '!=', $user->id)->where('email', $pending)->exists()) {
            $user->forceFill(['pending_email' => null])->save();

            return $back->with('error', 'Este email já foi usado por outra conta. Escolhe outro.');
        }

        $user->forceFill(['email' => $pending, 'pending_email' => null, 'email_verified_at' => now()])->save();

        return $back->with('success', "O teu email passou a ser {$pending}.");
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', new StrongPassword(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.required'         => 'Escreve a tua palavra-passe actual.',
            'current_password.current_password' => 'A palavra-passe actual está incorrecta.',
            'password.required'                 => 'Escolhe a nova palavra-passe.',
            'password.confirmed'                => 'As duas palavras-passe não são iguais.',
            'password.different'                => 'A nova palavra-passe tem de ser diferente da actual.',
        ]);

        $user = $request->user();
        $user->forceFill(['password' => Hash::make($data['password'])])->save();

        // Termina as outras sessões abertas com a palavra-passe antiga (esta fica).
        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        SafeMail::attempt(fn () => Notification::route('mail', $user->email)->notify(new PasswordChangedNotification()));

        return back()->with('success', 'Palavra-passe alterada. As outras sessões foram terminadas.');
    }
}
