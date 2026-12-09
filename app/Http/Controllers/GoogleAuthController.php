<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Notification;
use App\Notifications\GoogleLinkedNotification;
use App\Support\SafeMail;

use App\Exceptions\GoogleAuthException;
use App\Models\House;
use App\Models\User;
use App\Services\GoogleOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GoogleAuthController extends Controller
{
    /** 1.º passo: manda a pessoa para a Google. */
    public function redirect(Request $request, GoogleOAuth $google): RedirectResponse
    {
        abort_unless($google->enabled(), 404);

        $state    = Str::random(40);
        $verifier = Str::random(64);

        // PKCE: a Google só devolve o perfil a quem souber o "verifier" original.
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $request->session()->put('google_oauth', [
            'state'    => $state,
            'verifier' => $verifier,
            'created'  => time(),
        ]);

        return redirect()->away($google->authorizationUrl($state, $challenge));
    }

    /** 2.º passo: a Google devolve a pessoa a esta página. */
    public function callback(Request $request, GoogleOAuth $google): RedirectResponse
    {
        abort_unless($google->enabled(), 404);

        $flow = $request->session()->pull('google_oauth');

        if ($request->filled('error')) {
            return $this->fail('Cancelaste o início de sessão com a Google.');
        }

        if (! is_array($flow)
            || ! hash_equals((string) $flow['state'], (string) $request->query('state'))
            || time() - (int) $flow['created'] > 600) {
            return $this->fail('O pedido expirou ou é inválido. Tenta de novo.');
        }

        if (! $request->filled('code')) {
            return $this->fail('A Google não devolveu o código de autorização.');
        }

        try {
            $profile = $google->profile((string) $request->query('code'), (string) $flow['verifier']);
        } catch (GoogleAuthException $e) {
            return $this->fail($e->getMessage());
        }

        if (! $profile['email_verified']) {
            return $this->fail('O email da tua conta Google não está verificado.');
        }

        $user = User::where('google_id', $profile['sub'])->first();

        if (! $user) {
            $user = User::where('email', $profile['email'])->first();

            if ($user) {
                if ($user->google_id && $user->google_id !== $profile['sub']) {
                    return $this->fail('Esta conta já está associada a outra conta Google.');
                }

                // Alguém pode ter registado este email sem o confirmar. Como agora a Google
                // prova que o email é de quem está a entrar, anulamos a palavra-passe antiga.
                if (! $user->email_verified_at) {
                    $user->password          = Hash::make(Str::random(48));
                    $user->remember_token    = Str::random(60);
                    $user->email_verified_at = now();

                    if (Schema::hasTable('sessions')) {
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                    }
                }

                $user->google_id = $profile['sub'];
                $user->save();

                SafeMail::attempt(fn () => Notification::route('mail', $user->email)->notify(new GoogleLinkedNotification()));
            }
        }

        if ($user) {
            return $this->signIn($request, $user);
        }

        // Conta nova: falta só escolher o nome da casa de jogo.
        if ($this->mode() === 'closed') {
            return $this->fail('Os registos estão fechados. Pede um convite ao dono de uma casa de jogo.');
        }

        $request->session()->put('google_signup', Arr::only($profile, ['sub', 'email', 'name']) + ['created' => time()]);

        return redirect()->route('google.complete');
    }

    /** Conta nova com Google: pede o nome da casa. */
    public function complete(): View|RedirectResponse
    {
        $signup = session('google_signup');

        if (! $this->validSignup($signup)) {
            return redirect()->route('login');
        }

        return view('auth.google-complete', ['signup' => $signup, 'mode' => $this->mode()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $signup = $request->session()->get('google_signup');

        if (! $this->validSignup($signup)) {
            return $this->fail('O pedido expirou. Tenta de novo.');
        }

        abort_if($this->mode() === 'closed', 403, 'Os registos estão fechados de momento.');

        $rules = ['house_name' => ['required', 'string', 'min:3', 'max:100']];

        if ($this->mode() === 'code') {
            $rules['invite_code'] = ['required', 'string'];
        }

        $data = $request->validate($rules, [
            'house_name.required'  => 'Dá um nome à tua casa de jogo.',
            'house_name.min'       => 'O nome da casa tem de ter pelo menos 3 letras.',
            'invite_code.required' => 'Escreve o código de convite.',
        ]);

        if ($this->mode() === 'code'
            && ! hash_equals((string) config('casa.registration_code'), (string) $data['invite_code'])) {
            return back()->withInput()->withErrors(['invite_code' => 'Código de convite inválido.']);
        }

        if (User::where('email', $signup['email'])->orWhere('google_id', $signup['sub'])->exists()) {
            return $this->fail('Já existe uma conta com este email. Entra com a Google.');
        }

        [$house, $user] = DB::transaction(function () use ($data, $signup) {
            $house = House::create([
                'name' => $data['house_name'],
                'slug' => House::uniqueSlug($data['house_name']),
            ]);

            $user = new User([
                'name'     => $signup['name'],
                'email'    => $signup['email'],
                // Conta criada pela Google: não tem palavra-passe própria (pode criar uma em "Esqueceste a palavra-passe?").
                'password' => Hash::make(Str::random(48)),
            ]);
            $user->house_id          = $house->id;
            $user->google_id         = $signup['sub'];
            $user->email_verified_at = now();   // a Google já confirmou o email
            $user->save();

            $house->owner_id = $user->id;
            $house->save();

            return [$house, $user];
        });

        $request->session()->forget('google_signup');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard', ['house' => $house->slug])
            ->with('success', "A tua casa de jogo \"{$house->name}\" foi criada! Começa por criar uma temporada e os jogadores.");
    }

    private function signIn(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function validSignup(mixed $signup): bool
    {
        return is_array($signup)
            && isset($signup['sub'], $signup['email'], $signup['created'])
            && time() - (int) $signup['created'] < 1800;
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }

    private function mode(): string
    {
        return in_array(config('casa.registration'), ['open', 'code', 'closed'], true)
            ? config('casa.registration')
            : 'open';
    }
}
