@extends('layouts.app')

@section('title', 'Configurar a plataforma')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1">Configurar a plataforma</h1>
                    <p class="text-muted small mb-3">
                        Cria o administrador da plataforma. Esta página só existe enquanto ainda não houver
                        administrador: depois de o criares, desaparece e não dá para criar outro.
                    </p>

                    @unless ($keyConfigured)
                        <div class="alert alert-warning mb-0">
                            <div class="fw-semibold mb-1">Falta a chave de configuração</div>
                            <p class="small mb-2">
                                Para proteger esta página, define uma chave secreta no ficheiro <code>.env</code>
                                (uma frase longa que só tu conheças):
                            </p>
                            <pre class="bg-white border rounded p-2 small mb-2"><code>PLATFORM_SETUP_KEY=uma-frase-longa-e-secreta</code></pre>
                            <p class="small mb-0">
                                Depois corre <code>php artisan config:clear</code> e recarrega esta página.
                            </p>
                        </div>
                    @else
                        @if ($errors->any())
                            <div class="alert alert-danger py-2">
                                @foreach ($errors->unique() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <form action="{{ route('platform.setup') }}" method="POST" autocomplete="off" data-once>
                            @csrf

                            <div class="mb-3">
                                <label for="setup_key" class="form-label">Chave de configuração *</label>
                                <input type="password" id="setup_key" name="setup_key" class="form-control"
                                       autocomplete="off" autofocus required>
                                <div class="form-text">A que definiste em <code>PLATFORM_SETUP_KEY</code> no <code>.env</code>.</div>
                            </div>

                            <hr class="my-4">
                            <p class="small text-muted mb-3">A conta do administrador (não precisa de casa de jogo):</p>

                            <div class="mb-3">
                                <label for="name" class="form-label">Nome *</label>
                                <input type="text" id="name" name="name" class="form-control"
                                       value="{{ old('name') }}" autocomplete="name" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" id="email" name="email" class="form-control"
                                       value="{{ old('email') }}" autocomplete="username" required>
                            </div>

                            <x-password-input name="password" label="Palavra-passe *" :meter="true" :min="10" />

                            <x-password-input name="password_confirmation" label="Repete a palavra-passe *" match="password" />

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Criar administrador e entrar</button>
                            </div>
                        </form>
                    @endunless
                </div>
            </div>
        </div>
    </div>
@endsection
