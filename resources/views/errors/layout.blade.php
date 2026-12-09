<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('heading') · Casa do Game</title>
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
    <main class="container text-center py-5" style="max-width: 560px;">
        <div class="display-2 fw-bold" style="color: #0B7A4B;">@yield('code')</div>
        <h1 class="h3 mb-3">@yield('heading')</h1>
        <p class="text-muted mb-4">@yield('message')</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            @yield('actions')
            <a href="{{ url('/') }}" class="btn btn-primary">Ir para o início</a>
        </div>
    </main>
</body>
</html>
