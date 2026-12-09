<?php

namespace App\Http\Controllers;
use App\Support\Email;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => Email::normalize($request->input('email'))]);

        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Escreve o teu email.',
            'email.email'       => 'O email não é válido.',
            'password.required' => 'Escreve a palavra-passe.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email ou palavra-passe incorrectos.'])
                ->onlyInput('email');
        }

        // Novo identificador de sessão depois de entrar (protege contra roubo de sessão)
        $request->session()->regenerate();

        // "/" encaminha: administrador da plataforma -> Plataforma; os outros -> a sua casa.
        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Saíste da tua conta.');
    }
}
