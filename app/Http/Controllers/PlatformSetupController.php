<?php

namespace App\Http\Controllers;
use App\Rules\ValidEmail;

use App\Exceptions\PlatformAdminAlreadyExists;
use App\Services\PlatformAdminService;
use App\Rules\StrongPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PlatformSetupController extends Controller
{
    public function __construct(private PlatformAdminService $admins)
    {
    }

    public function show(): View
    {
        return view('platform.setup', [
            'keyConfigured' => filled(config('casa.setup_key')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Sem chave definida no servidor, a página não faz nada.
        abort_unless(filled(config('casa.setup_key')), 404);

        // 1.º a chave: sem ela, nem sequer dizemos se um email já existe.
        $request->validate(['setup_key' => ['required', 'string']], [
            'setup_key.required' => 'Escreve a chave de configuração.',
        ]);

        if (! hash_equals((string) config('casa.setup_key'), (string) $request->input('setup_key'))) {
            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors(['setup_key' => 'Chave de configuração inválida.']);
        }

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email:rfc', 'max:255', new ValidEmail(), 'unique:users,email'],
            'password' => ['required', 'string', new StrongPassword(10), 'confirmed'],
        ], [
            'name.required'      => 'Escreve o teu nome.',
            'email.required'     => 'Escreve o teu email.',
            'email.email'        => 'O email não é válido.',
            'email.unique'       => 'Já existe uma conta com este email. Usa outro.',
            'password.required'  => 'Escolhe uma palavra-passe.',
            'password.min'       => 'A palavra-passe do administrador tem de ter pelo menos 10 caracteres.',
            'password.confirmed' => 'As duas palavras-passe não são iguais.',
        ]);

        try {
            $user = $this->admins->create($data['name'], mb_strtolower(trim($data['email'])), $data['password']);
        } catch (PlatformAdminAlreadyExists) {
            abort(404);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('platform.houses')
            ->with('success', 'Administrador da plataforma criado. Bem-vindo(a)!');
    }
}
