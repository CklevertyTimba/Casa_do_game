@extends('layouts.app')

@section('title', 'Entrar')

@section('content')
     
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-6 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-3">

                       <img src="{{ asset('images/u.png') }}" alt="k" width="90" >

                        <div class="fw-bold mt-2">Casa do Game</div>
                    </div>
                    <h1 class="h4 mb-1 text-center">Entrar</h1>
                    <p class="text-muted small mb-2 text-center">
                        Plataforma em Desenvolvimento <br>(versao beta)

                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            @foreach ($errors->unique() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <x-google-button label="Entrar com Google" />

                    <form action="{{ route('login') }}" method="POST" data-once>
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}"
                                   value="{{ old('email') }}" autocomplete="username" autofocus required>
                        </div>

                        <x-password-input name="password" label="Palavra-passe" autocomplete="current-password" />

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div class="form-check mb-0">
                                <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input">
                                <label for="remember" class="form-check-label">Manter sessão iniciada</label>
                            </div>
                            <a href="{{ route('password.request') }}" class="small">Esqueceste a palavra-passe?</a>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Entrar</button>
                        </div>
                    </form>

                    @if (config('casa.registration') !== 'closed')
                        <p class="text-center small text-muted mt-3 mb-0">
                            Ainda não tens conta? <a href="{{ route('register') }}">Cria a tua casa de jogo</a>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
