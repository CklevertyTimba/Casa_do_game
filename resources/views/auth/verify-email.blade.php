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

                    <p class="small text-muted mt-3 mb-0">
                        Não encontras o email? Vê também a pasta de spam.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
