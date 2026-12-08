@extends('layouts.app')

@section('title', 'Esqueci a palavra-passe')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-6 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1 text-center">Esqueceste a palavra-passe?</h1>
                    <p class="text-muted small mb-3 text-center">
                        Escreve o email da tua conta. Enviamos-te um <strong>código de 6 números</strong>
                        para escolheres uma palavra-passe nova.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            @foreach ($errors->unique() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('password.email') }}" method="POST" data-once>
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control"
                                   value="{{ old('email') }}" autocomplete="username" autofocus required>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Enviar código</button>
                        </div>
                    </form>

                    <p class="text-center small mt-3 mb-0">
                        <a href="{{ route('login') }}">Voltar a Entrar</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
