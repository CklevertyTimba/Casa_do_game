<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('code') | Suburbio Gaming</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>

        :root{
            --bg:#f8fafc;
            --card:#ffffff;
            --text:#0f172a;
            --muted:#64748b;
            --primary:#2563eb;
            --border:#e2e8f0;
        }

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        body{
            min-height:100dvh;
            display:flex;
            justify-content:center;
            align-items:center;
            padding:2rem;

            background:var(--bg);

            color:var(--text);

            font-family:
                "Segoe UI",
                sans-serif;
        }

        .container-error{
            width:min(100%, 900px);
        }

        .error-card{

            background:var(--card);

            border:1px solid var(--border);

            border-radius:24px;

            padding:clamp(2rem,5vw,4rem);

            text-align:center;

            animation:fadeUp .4s ease;

            box-shadow:
                0 10px 30px rgba(15,23,42,.05);
        }

        .brand{

            font-size:.95rem;

            font-weight:700;

            color:var(--primary);

            letter-spacing:2px;

            margin-bottom:2rem;
        }

        .error-icon{

            font-size:clamp(4rem,10vw,6rem);

            color:var(--primary);

            margin-bottom:1rem;
        }

        .error-code{

            font-size:clamp(4rem,12vw,7rem);

            font-weight:300;

            color:#94a3b8;

            line-height:1;

            margin-bottom:1rem;
        }

        .error-title{

            font-size:clamp(1.6rem,4vw,2.5rem);

            font-weight:700;

            margin-bottom:1rem;
        }

        .error-message{

            max-width:600px;

            margin:0 auto 2rem;

            color:var(--muted);

            font-size:1rem;

            line-height:1.8;
        }

        .actions{

            display:flex;

            justify-content:center;

            gap:12px;

            flex-wrap:wrap;
        }

        .btn-home{

            background:var(--primary);

            color:white;

            border:none;

            border-radius:12px;

            padding:12px 24px;

            font-weight:600;

            transition:.2s;
        }

        .btn-home:hover{

            background:#1d4ed8;

            color:white;
        }

        .btn-secondary-custom{

            background:white;

            color:var(--text);

            border:1px solid var(--border);

            border-radius:12px;

            padding:12px 24px;

            font-weight:600;

            text-decoration:none;
        }

        .btn-secondary-custom:hover{

            background:#f8fafc;
        }

        @keyframes fadeUp{

            from{
                opacity:0;
                transform:translateY(20px);
            }

            to{
                opacity:1;
                transform:translateY(0);
            }

        }

        @media (max-width:768px){

            body{
                padding:1rem;
            }

            .error-card{
                border-radius:18px;
            }

            .actions{
                flex-direction:column;
            }

            .btn-home,
            .btn-secondary-custom{
                width:100%;
            }
        }

    </style>

</head>

<body>

<div class="container-error">

    <div class="error-card">

        <div class="brand">
            SUBURBIO GAMING
        </div>

        <div class="error-icon">
            @yield('icon')
        </div>

        <div class="error-code">
            @yield('code')
        </div>

        <h1 class="error-title">
            @yield('title')
        </h1>

        <p class="error-message">
            @yield('message')
        </p>

        <div class="actions">

            <a href="{{ url('/') }}"
               class="btn btn-home">
                Voltar ao Lobby
            </a>

            <button onclick="history.back()"
                    class="btn btn-secondary-custom">
                Página Anterior
            </button>

        </div>

    </div>

</div>

</body>
</html>