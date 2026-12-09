@extends('layouts.app')

@section('title', 'A minha conta')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <h1 class="h3 mb-3">A minha conta</h1>

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->unique() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="card shadow-sm mb-3">
                <div class="card-header">Os teus dados</div>
                <div class="card-body">
                    <div class="mb-2"><span class="text-muted">Nome:</span> {{ $user->name }}</div>
                    <div class="mb-2">
                        <span class="text-muted">Email:</span> {{ $user->email }}
                        @if ($user->email_verified_at)
                            <span class="badge text-bg-success">Confirmado</span>
                        @else
                            <span class="badge text-bg-warning">Por confirmar</span>
                        @endif
                    </div>
                    @if ($user->pending_email)
                        <div class="alert alert-info py-2 mb-0 small">
                            À espera de confirmação: <strong>{{ $user->pending_email }}</strong>.
                            Abre o link que enviámos para esse email para concluir a mudança.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header">Mudar de email</div>
                <div class="card-body">
                    <form action="{{ route('account.email') }}" method="POST" data-once>
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="email" class="form-label">Novo email</label>
                            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required autocomplete="email">
                            <div class="form-text">
                                Enviamos um link para o novo email, e o teu email só muda depois de o abrires.
                                Avisamos também o email actual.
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="email_current_password" class="form-label">A tua palavra-passe</label>
                            <input type="password" id="email_current_password" name="current_password" class="form-control" required autocomplete="current-password">
                        </div>
                        <button type="submit" class="btn btn-primary">Pedir mudança de email</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header">Mudar a palavra-passe</div>
                <div class="card-body">
                    @if ($user->google_id)
                        <div class="alert alert-info small">
                            Entras com a Google? Se nunca definiste uma palavra-passe, usa
                            <a href="{{ route('password.request') }}">"Esqueceste a palavra-passe?"</a> para criar uma.
                        </div>
                    @endif
                    <form action="{{ route('account.password') }}" method="POST" data-once>
                        @csrf
                        @method('PUT')
                        <x-password-input name="current_password" label="Palavra-passe actual" autocomplete="current-password" />
                        <x-password-input name="password" label="Nova palavra-passe" :meter="true" />
                        <x-password-input name="password_confirmation" label="Repete a nova palavra-passe" match="password" />
                        <button type="submit" class="btn btn-primary">Mudar palavra-passe</button>
                    </form>
                </div>
            </div>

            <a href="{{ route('home') }}" class="btn btn-outline-secondary">Voltar</a>
        </div>
    </div>
@endsection
