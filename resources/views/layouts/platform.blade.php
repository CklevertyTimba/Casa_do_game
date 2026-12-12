<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0A1628">
    <title>@yield('title', 'Plataforma') · Casa do Game</title>
    <link href="{{ asset('css/bootstrap.min.css') }}" rel="stylesheet"
          onerror="this.onerror=null;this.href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}" rel="stylesheet">
    <link href="{{ asset('css/platform.css') }}" rel="stylesheet">
</head>
<body class="pf-body" id="pfBody">

<div class="pf-overlay" id="pfOverlay"></div>

<aside class="pf-sidebar" id="pfSidebar">
    <div class="pf-brand">
        <img src="{{ asset('images/u.png') }}" alt="k" width="35" >
        <div>
            <div class="pf-brand-name">Casa do Game</div>
            <div class="pf-brand-sub">Plataforma</div>
        </div>
    </div>

    <nav class="pf-nav">
        <a href="#visao-geral" class="pf-link active"><x-pf-icon name="grid" /> Visão geral</a>
        <a href="#casas" class="pf-link"><x-pf-icon name="home" /> Casas de jogo</a>
        <a href="#actividade" class="pf-link"><x-pf-icon name="pulse" /> Actividade</a>
    </nav>

    <div class="pf-user">
        <a href="{{ route('account.show') }}" class="pf-user-name d-block" style="text-decoration: none; color: inherit;"
           title="As definições da tua conta">{{ auth()->user()->name }}</a>
        <div class="pf-user-email mb-2">{{ auth()->user()->email }}</div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="pf-logout"><x-pf-icon name="logout" :size="16" /> Sair</button>
        </form>
    </div>
</aside>

<div class="pf-main">
    <header class="pf-topbar">
        <button type="button" class="pf-burger" id="pfBurger" aria-label="Abrir menu">
            <x-pf-icon name="menu" :size="22" />
        </button>
        <div>
            <h1 class="pf-title">@yield('heading', 'Plataforma')</h1>
            <div class="pf-sub">@yield('subheading')</div>
        </div>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="pf-live" id="pfLive" title="O painel actualiza-se sozinho de 10 em 10 segundos">
                <span class="pf-dot pf-dot-on" id="pfLiveDot"></span>
                <span id="pfLiveText">Ao vivo</span>
            </span>
            <span class="small text-muted d-none d-md-block">{{ now()->format('d/m/Y') }}</span>
        </div>
    </header>

    <main class="pf-content">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->unique() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
<script>window.bootstrap || document.write('<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"><\/script>')</script>
<script>
    (function () {
        var body = document.getElementById('pfBody');
        document.getElementById('pfBurger').addEventListener('click', function () { body.classList.add('pf-open'); });
        document.getElementById('pfOverlay').addEventListener('click', function () { body.classList.remove('pf-open'); });

        document.querySelectorAll('.pf-link').forEach(function (link) {
            link.addEventListener('click', function () {
                document.querySelectorAll('.pf-link').forEach(function (l) { l.classList.remove('active'); });
                link.classList.add('active');
                body.classList.remove('pf-open');
            });
        });
    })();
</script>
@stack('scripts')
</body>
</html>
