@extends('layouts.app')

@section('title', 'Casa do Game')

@section('content')
    <div class="text-center py-4">
        <h1 class="display-6 fw-bold mb-2">Casa do Game</h1>
        <p class="lead text-muted mb-4">
            Gere a liga  da tua casa de jogo: jogadores, jogos, classificação,
            prémios e um ecrã de TV que actualiza em tempo real.
        </p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            @if (config('casa.registration') !== 'closed')
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Criar a minha casa de jogo</a>
            @endif
            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-lg">Entrar</a>
        </div>
    </div>

    <h2 class="h5 mt-4 mb-3">Casas de jogo</h2>

    <div class="card shadow-sm">
        <ul class="list-group list-group-flush">
            @forelse ($houses as $h)
                <li class="list-group-item">
                    <a href="{{ route('dashboard', ['house' => $h->slug]) }}"
                       class="d-flex justify-content-between align-items-center text-decoration-none text-dark">
                        <span class="fw-semibold">{{ $h->name }}</span>
                        <span class="text-muted small">
                            {{ $h->players_count }} {{ $h->players_count === 1 ? 'jogador' : 'jogadores' }}
                        </span>
                    </a>
                </li>
            @empty
                <li class="list-group-item text-center text-muted py-4">
                    Ainda não há casas de jogo na lista pública.
                </li>
            @endforelse
        </ul>
    </div>
@endsection
