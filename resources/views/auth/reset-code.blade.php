@extends('layouts.app')

@section('title', 'Introduz o código')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-6 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1 text-center">Verifica o teu email</h1>
                    <p class="text-muted small mb-3 text-center">
                        Se existir uma conta com <strong>{{ $maskedEmail }}</strong>, enviámos um código
                        de 6 números. Vale {{ $minutes }} minutos.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            @foreach ($errors->unique() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('password.verify') }}" method="POST" data-once>
                        @csrf

                        <div class="mb-3">
                            <label for="code" class="form-label">Código</label>
                            <input type="text" id="code" name="code"
                                   class="form-control form-control-lg text-center code-input {{ $errors->has('code') ? 'is-invalid' : '' }}"
                                   inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                                   placeholder="000000" autofocus required>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Verificar código</button>
                        </div>
                    </form>

                    <form action="{{ route('password.resend') }}" method="POST" class="text-center mt-3"
                          data-resend data-cooldown="{{ $cooldown }}">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm p-0" data-resend-btn>Reenviar código</button>
                        <span class="small text-muted" data-resend-timer></span>
                    </form>

                    <p class="text-center small mt-3 mb-0">
                        <a href="{{ route('password.request') }}">Usar outro email</a> ·
                        <a href="{{ route('login') }}">Voltar a Entrar</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
