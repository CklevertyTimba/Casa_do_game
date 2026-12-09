<?php

namespace App\Http\Controllers;
use App\Support\Email;
use App\Rules\ValidEmail;

use App\Models\House;
use App\Models\User;
use App\Services\VerificationMailer;
use App\Rules\StrongPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register', ['mode' => $this->mode()]);
    }

    /**
     * Criar conta = criar uma casa de jogo nova + o administrador dela.
     */
    public function store(Request $request, VerificationMailer $mailer): RedirectResponse
    {
        $request->merge(['email' => Email::normalize($request->input('email'))]);

        abort_if($this->mode() === 'closed', 403, 'Os registos estão fechados de momento.');

        // Campo-armadilha: as pessoas não o vêem, os robôs preenchem-no.
        if (filled($request->input('website_url'))) {
            return redirect()->route('home');
        }

        $rules = [
            'house_name' => ['required', 'string', 'min:3', 'max:100'],
            'name'       => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email:rfc', 'max:255', new ValidEmail(), 'unique:users,email'],
            'password'   => ['required', 'string', new StrongPassword(), 'confirmed'],
        ];

        if ($this->mode() === 'code') {
            $rules['invite_code'] = ['required', 'string'];
        }

        $data = $request->validate($rules, [
            'house_name.required'  => 'Dá um nome à tua casa de jogo.',
            'house_name.min'       => 'O nome da casa tem de ter pelo menos 3 letras.',
            'name.required'        => 'Escreve o teu nome.',
            'email.required'       => 'Escreve o teu email.',
            'email.email'          => 'O email não é válido.',
            'email.unique'         => 'Já existe uma conta com este email.',
            'password.required'    => 'Escolhe uma palavra-passe.',
            'password.min'         => 'A palavra-passe tem de ter pelo menos 8 caracteres.',
            'password.confirmed'   => 'As duas palavras-passe não são iguais.',
            'invite_code.required' => 'Escreve o código de convite.',
        ]);

        if ($this->mode() === 'code'
            && ! hash_equals((string) config('casa.registration_code'), (string) $data['invite_code'])) {
            return back()->withInput()->withErrors(['invite_code' => 'Código de convite inválido.']);
        }

        [$house, $user] = DB::transaction(function () use ($data) {
            $house = House::create([
                'name' => $data['house_name'],
                'slug' => House::uniqueSlug($data['house_name']),
            ]);

            $user = new User([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->house_id = $house->id;   // não é "fillable": atribuído de propósito
            $user->save();

            $house->owner_id = $user->id;   // quem cria a casa é o dono
            $house->save();

            return [$house, $user];
        });

        Auth::login($user);
        $request->session()->regenerate();

        $redirect = redirect()->route('dashboard', ['house' => $house->slug])
            ->with('success', "A tua casa de jogo \"{$house->name}\" foi criada! Confirma o teu email para a poderes gerir.");

        try {
            $mailer->send($user);
        } catch (\Throwable $e) {
            report($e);
            $redirect->with('error', 'A conta foi criada, mas não conseguimos enviar o email de confirmação. Usa "Reenviar email" daqui a pouco.');
        }

        return $redirect;
    }

    private function mode(): string
    {
        return in_array(config('casa.registration'), ['open', 'code', 'closed'], true)
            ? config('casa.registration')
            : 'open';
    }
}
