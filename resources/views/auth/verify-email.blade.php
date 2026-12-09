@extends('layouts.app')

@section('title', 'Confirma o teu email')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <h1 class="h4 mb-2">Confirma o teu email</h1>
                    <p class="text-muted">
                        Enviámos um link de confirmação para
                        <strong>{{ auth()->user()->email }}</strong>.
                        Abre-o para poderes gerir a tua casa de jogo. O link vale 24 horas.
                    </p>

                    <form action="{{ route('verification.send') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary">Reenviar email</button>
                    </form>

                    <hr class="my-4">
                    <p class="small text-muted mb-2">Escreveste o email errado?</p>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#fixEmail">Corrigir o email</button>
                    <div id="fixEmail" class="collapse {{ $errors->any() ? 'show' : '' }} text-start mt-3">
                        <form action="{{ route('verification.change') }}" method="POST" data-once>
                            @csrf
                            @if ($errors->any())
                                <div class="alert alert-danger py-2 small">
                                    @foreach ($errors->unique() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>
                            @endif
                            <div class="mb-3">
                                <label for="fix_email" class="form-label">Email correcto</label>
                                <input type="email" id="fix_email" name="email" class="form-control" value="{{ old('email') }}" required autocomplete="email">
                            </div>
                            <div class="mb-3">
                                <label for="fix_password" class="form-label">A tua palavra-passe</label>
                                <input type="password" id="fix_password" name="current_password" class="form-control" required autocomplete="current-password">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Corrigir e reenviar</button>
                        </form>
                    </div>

                    <p class="small text-muted mt-3 mb-0">
                        Não encontras o email? Vê também a pasta de spam.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
