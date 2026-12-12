@php
    $house   = \App\Support\CurrentHouse::get();
    $isAdmin = $house && auth()->check() && (int) auth()->user()->house_id === (int) $house->id;
    $isOwner = $isAdmin && (int) $house->ownerUserId() === (int) auth()->id();
    $isSuper = auth()->check() && (bool) auth()->user()->is_super;

    // Páginas públicas da casa. As de gestão ficam no submenu "Gestão".
    $menu = [
        ['dashboard',       'Início',        'dashboard'],
        ['standings.index', 'Classificação', 'standings.*'],
        ['fixtures.index',  'Jogos',         'fixtures.*'],
        ['seasons.index',   'Temporadas',        'seasons.*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0A1628">
    @if ($favicon = \App\Support\Icons::url('ball'))
        <link rel="icon" href="{{ $favicon }}">
    @endif
    <title>@yield('title', 'Casa do Game'){{ $house ? ' · ' . $house->name : '' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet"
          onerror="this.onerror=null;this.href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark cg-navbar sticky-top mb-4">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ $house ? route('dashboard') : route('home') }}">
            @if ($brandLogo = \App\Support\Icons::url('ball'))
                <img src="{{ $brandLogo }}" alt="" width="32" height="32" style="object-fit: contain;">
            @else
                 <img src="{{ asset('images/u.png') }}" alt="k" width="35" >
            @endif
            <span>{{ $house?->name ?? 'Casa do Game' }}</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainMenu" aria-controls="mainMenu"
                aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainMenu">
            <ul class="navbar-nav me-auto">
                @if ($house)
                    @foreach ($menu as [$route, $label, $pattern])
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}"
                               href="{{ route($route) }}">{{ $label }}</a>
                        </li>
                    @endforeach

                    @if ($isAdmin)
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('players.*', 'icons.*', 'team.*', 'house.*') ? 'active' : '' }}"
                               href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Gestão</a>
                            <ul class="dropdown-menu dropdown-menu-dark">
                                <li><a class="dropdown-item" href="{{ route('players.index') }}">Jogadores</a></li>
                                <li><a class="dropdown-item" href="{{ route('icons.index') }}">Ícones</a></li>
                                @if ($isOwner)
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="{{ route('team.index') }}">Equipa</a></li>
                                    <li><a class="dropdown-item" href="{{ route('house.edit') }}">Definições da casa</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                @endif
            </ul>

            <div class="d-flex align-items-center gap-2 mb-2 mb-lg-0">
                @if ($house)
                    <a class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-2"
                       href="{{ route('tv.ranking') }}" target="_blank" rel="noopener">
                        <x-icon name="tv" fallback="📺" :size="18" /> Modo TV
                    </a>
                @endif

                @auth
                    @unless ($isAdmin || $isSuper)
                        <a href="{{ route('home') }}" class="btn btn-sm btn-outline-light">A minha casa</a>
                    @endunless
                    <a href="{{ route('account.show') }}" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-2"
                       title="As definições da tua conta" aria-label="A minha conta: {{ auth()->user()->name }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/>
                        </svg>
                        <span class="text-truncate" style="max-width: 9rem;">{{ auth()->user()->name }}</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Sair</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-primary">Entrar</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main class="container pb-5">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if (session('dev_link'))
        <div class="alert alert-warning">
            <strong>Modo de desenvolvimento:</strong> os emails não são enviados (ficam em
            <code>storage/logs/laravel.log</code>). Usa este link:<br>
            <a href="{{ session('dev_link') }}" class="text-break">{{ session('dev_link') }}</a>
        </div>
    @endif

    @if (session('dev_code'))
        <div class="alert alert-warning">
            <strong>Modo de desenvolvimento:</strong> os emails não são enviados (ficam em
            <code>storage/logs/laravel.log</code>). O teu código é:
            <span class="fs-5 fw-bold ms-1" style="letter-spacing: .15em;">{{ session('dev_code') }}</span>
        </div>
    @endif

    @auth
        @if (is_null(auth()->user()->email_verified_at) && ! request()->routeIs('verification.notice'))
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>
                    Confirma o teu email (<strong>{{ auth()->user()->email }}</strong>)
                    para poderes gerir a tua casa de jogo.
                </span>
                <form action="{{ route('verification.send') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-dark">Reenviar email</button>
                </form>
            </div>
        @endif
    @endauth

    @yield('content')
</main>

<script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/password.js') }}" defer></script>
<script>window.bootstrap || document.write('<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"><\/script>')</script>
    <footer class="text-center small text-muted py-4">
        <a href="{{ route('legal.terms') }}" class="text-muted">Termos</a> ·
        <a href="{{ route('legal.privacy') }}" class="text-muted">Privacidade</a>
        © {{ date('Y') }} Casa do game.
            Versão 1.0.0 | Todos os direitos reservados. <br>
            Desenvolvido por Ckleverty Timba
    </footer>
</body>
</html>
