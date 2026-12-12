<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\CurrentHouse::get()?->name ?? 'Casa do Game' }} · TV</title>
    <style>
        :root {
            --bg: #06101F; --card: #0E1E38; --line: #1B3156;
            --text: #EAF1FB; --muted: #8FA3BF;
            --gold: #F5B301; --silver: #C6D0DE; --bronze: #D58A4F;
            --green: #22C55E; --red: #F43F5E;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            background: var(--bg); color: var(--text);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            display: flex; flex-direction: column; overflow: hidden;
        }
        header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 2vh 3vw; border-bottom: 1px solid var(--line);
        }
        .brand  { font-size: clamp(18px, min(4vh, 6vw), 48px); font-weight: 700; }
        .season { color: var(--muted); font-size: clamp(12px, min(2.4vh, 3.6vw), 28px); margin-top: .3vh; }
        .meta   { text-align: right; color: var(--muted); font-size: clamp(11px, min(2vh, 3vw), 22px); }
        .dot    { display: inline-block; width: .7em; height: .7em; border-radius: 50%;
                  background: var(--green); margin-right: .4em; }
        .dot.off { background: var(--red); }

        .banner {
            margin: 2vh 3vw 0; padding: 1.4vh 2vw; text-align: center; font-weight: 600;
            font-size: clamp(14px, min(3vh, 4.4vw), 34px); color: var(--gold);
            background: #3A2C06; border: 1px solid var(--gold); border-radius: 12px;
        }

        main {
            flex: 1; min-height: 0; display: grid;
            grid-template-columns: 2fr 1fr; gap: 2vw; padding: 2vh 3vw;
        }
        .side { display: flex; flex-direction: column; gap: 2vh; min-height: 0; }
        .panel {
            background: var(--card); border: 1px solid var(--line); border-radius: 16px;
            padding: 1.5vh 1.5vw; overflow: hidden; min-height: 0;
        }
        .side .panel { flex: 1; }
        .panel h2 {
            margin: 0 0 1vh; font-size: clamp(12px, min(2.2vh, 3.4vw), 24px); color: var(--muted);
            font-weight: 600; text-transform: uppercase; letter-spacing: .06em;
        }

        table.standings {
            --rows: 4;
            width: 100%; border-collapse: collapse; text-align: center;
            font-size: clamp(13px, min(calc(62vh / (var(--rows) * 1.9)), 3.4vw), 42px);
        }
        .standings th {
            color: var(--muted); font-weight: 600; font-size: .6em;
            padding: .3em .4em; border-bottom: 1px solid var(--line);
        }
        .standings td { padding: .35em .4em; border-bottom: 1px solid var(--line); }
        .standings tr:last-child td { border-bottom: 0; }
        .standings .name { text-align: left; font-weight: 600; white-space: nowrap;
                           overflow: hidden; text-overflow: ellipsis; max-width: 0; width: 38%; }
        .standings .nick { color: var(--muted); font-weight: 400; font-size: .6em; margin-left: .5em; }
        .standings .pts  { font-weight: 800; font-size: 1.15em; }
        .standings .pos  { font-weight: 800; width: 2.2em; }
        .p1 .pos, .p1 .pts { color: var(--gold); }
        .p2 .pos           { color: var(--silver); }
        .p3 .pos           { color: var(--bronze); }
        .p1 { background: rgba(242, 201, 76, .08); }
        .pos-gd { color: var(--green); }
        .neg-gd { color: var(--red); }
        .empty  { color: var(--muted); padding: 3vh 0 !important; font-size: .8em; }

        ul.list { list-style: none; margin: 0; padding: 0; font-size: clamp(13px, min(2.6vh, 4vw), 30px); }
        ul.list li {
            display: flex; justify-content: space-between; align-items: center; gap: 1vw;
            padding: .6vh 0; border-bottom: 1px solid var(--line);
        }
        ul.list li:last-child { border-bottom: 0; }
        ul.list .t { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        ul.list .t.r { text-align: right; }
        ul.list .sc {
            font-weight: 800; background: var(--bg); border-radius: 8px; padding: .1em .6em;
        }
        ul.list .vs { color: var(--muted); }
        ul.list .none { color: var(--muted); justify-content: center; }

        .hint { position: fixed; right: 1vw; bottom: .8vh; color: #4A5F7E; font-size: 12px; }

        .msg { margin: auto; text-align: center; color: var(--muted); font-size: 3vh; }

        .brand .icon, .banner .icon { height: 1.1em; width: 1.1em; object-fit: contain; vertical-align: -.15em; }
        .standings .logo {
            height: 1.5em; width: 1.5em; object-fit: contain;
            vertical-align: middle; margin-right: .5em;
        }

        @@media (max-width: 900px), (orientation: portrait) {
            html, body { height: auto; min-height: 100%; }
            body { overflow: auto; }
            header { flex-wrap: wrap; gap: 1vh 3vw; padding: 1.5vh 4vw; }
            main { grid-template-columns: 1fr; padding: 2vh 4vw; }
            .banner { margin: 2vh 4vw 0; }
            .side .panel { flex: none; }
            .hint { display: none; }
        }
        /* identidade visual */
        body { background: radial-gradient(1200px 520px at 50% -160px, rgba(18, 160, 106, .20), transparent), var(--bg); }
        header { background: linear-gradient(90deg, rgba(18, 160, 106, .12), transparent 65%); }
        .panel { box-shadow: 0 12px 32px rgba(0, 0, 0, .28); }
        .p1 { background: linear-gradient(90deg, rgba(245, 179, 1, .18), rgba(245, 179, 1, .04)); }
        /* ===== ecrãs do mata-mata (sorteio, mata-mata, final, campeão) ===== */
        #po { position: fixed; inset: 0; z-index: 50; display: none; flex-direction: column; padding: 3vh 3vw 4vh; overflow: hidden;
              background: radial-gradient(1200px 520px at 50% -160px, rgba(18, 160, 106, .20), transparent), var(--bg); }
        #po.on { display: flex; }
        .po-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 3vh; color: var(--muted);
                   font-weight: 700; letter-spacing: .08em; font-size: clamp(14px, min(2.4vh, 2vw), 28px); position: relative; z-index: 2; }
        .po-status { color: var(--green); }
        .po-tag { color: var(--muted); font-weight: 700; font-size: clamp(12px, min(2vh, 1.7vw), 22px); letter-spacing: .06em; margin-bottom: .8vh; }
        .po-tag.gold { color: var(--gold); } .po-tag.green { color: var(--green); }
        .po-sub { color: var(--muted); font-size: clamp(13px, min(2.2vh, 1.8vw), 26px); } .po-sub.gold { color: var(--gold); font-weight: 700; }
        .po-bracket { flex: 1; min-height: 0; display: grid; grid-template-columns: 1fr 1.05fr 1fr; gap: 3vw; align-items: center; }
        .po-generic { grid-template-columns: none; grid-auto-flow: column; grid-auto-columns: 1fr; }
        .po-col, .po-center { display: flex; flex-direction: column; gap: 1.6vh; }
        .po-match { background: rgba(255, 255, 255, .02); }
        .po-box { display: flex; justify-content: space-between; align-items: center; gap: 1vw; background: var(--card);
                  border: 1px solid var(--line); border-radius: 14px; padding: 1.8vh 1.4vw; margin-top: .8vh; }
        .po-box.win { border-color: var(--green); border-width: 2px; } .po-box.lose { opacity: .55; } .po-box.tbd .po-name { color: var(--muted); font-style: italic; font-weight: 500; }
        .po-who { display: flex; align-items: baseline; gap: .8vw; min-width: 0; }
        .po-seed { color: var(--muted); font-size: clamp(12px, min(2vh, 1.6vw), 22px); }
        .po-name { font-weight: 700; font-size: clamp(18px, min(3.6vh, 3vw), 44px); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .po-score { font-weight: 800; font-size: clamp(22px, min(4.4vh, 3.6vw), 54px); }
        .po-win .po-score, .po-box.win .po-score { color: var(--green); }
        .po-strip { display: flex; justify-content: space-between; align-items: center; gap: 2vw; margin-top: 3vh; padding: 2vh 2vw;
                    background: var(--card); border: 1px solid var(--gold); border-radius: 14px; }
        .po-bigname { font-weight: 800; font-size: clamp(22px, min(5vh, 4vw), 60px); }
        .po-final { flex: 1; min-height: 0; display: grid; grid-template-columns: 1fr .9fr 1fr; gap: 2.4vw; align-items: stretch; margin-bottom: 4vh; }
        .po-big { position: relative; display: flex; flex-direction: column; justify-content: center; gap: 1.2vh; padding: 3vh 2vw;
                  background: var(--card); border: 1px solid var(--line); border-radius: 18px; }
        .po-big.gold { border: 2px solid var(--gold); } .po-big.win { border: 2px solid var(--green); }
        .po-bigscore { position: absolute; right: 1.6vw; top: 1.6vh; font-weight: 800; font-size: clamp(30px, min(7vh, 5vw), 80px); color: var(--muted); }
        .po-bigscore.win { color: var(--green); }
        .po-trophy { font-size: clamp(40px, 9vh, 96px); line-height: 1; } .po-trophy img { height: clamp(40px, 9vh, 96px); width: auto; } .po-trophy.big { font-size: clamp(70px, 18vh, 170px); }
        .po-trophy.big img { height: clamp(70px, 18vh, 170px); }
        .po-note { text-align: center; color: var(--muted); margin-bottom: 2vh; font-size: clamp(14px, 2.4vh, 28px); }
        .po-champ { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1.6vh; text-align: center; position: relative; z-index: 2; }
        .po-champname { font-weight: 800; font-size: clamp(40px, min(12vh, 9vw), 150px); }
        .po-prize { margin-top: 1vh; padding: 1.2vh 2vw; border: 1px solid var(--gold); border-radius: 999px; color: var(--gold); font-weight: 700; font-size: clamp(16px, 3vh, 34px); }
        .po-confetti { position: absolute; inset: 0; pointer-events: none; overflow: hidden; z-index: 1; }
        .po-confetti i { position: absolute; top: -4vh; width: .9vw; height: 1.6vh; opacity: .9; animation: po-fall linear infinite; }
        @keyframes po-fall { to { transform: translateY(110vh) rotate(540deg); } }
        .po-draw { flex: 1; display: flex; flex-direction: column; justify-content: center; gap: 5vh; }
        .po-pair { display: flex; flex-direction: column; align-items: center; gap: 1.4vh; }
        .po-pairrow { display: flex; align-items: center; gap: 3vw; perspective: 1400px; }
        .po-x { font-size: clamp(30px, 7vh, 80px); font-weight: 800; }
        .po-card { width: min(22vw, 340px); height: min(25vh, 250px); position: relative; transform-style: preserve-3d; transition: transform .8s ease; }
        .po-card.flip { transform: rotateY(180deg); }
        .po-face { position: absolute; inset: 0; backface-visibility: hidden; -webkit-backface-visibility: hidden; border-radius: 16px;
                   display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .6vh; background: var(--card); border: 2px solid var(--gold); }
        .po-front { transform: rotateY(180deg); border-color: var(--green); }
        .po-back span { font-size: clamp(40px, 10vh, 110px); font-weight: 800; color: var(--gold); } .po-back small, .po-front small { color: var(--muted); font-size: clamp(12px, 2.2vh, 24px); }
        .po-front strong { font-size: clamp(24px, min(5vh, 3.4vw), 56px); }
        @media (prefers-reduced-motion: reduce) { .po-confetti { display: none; } .po-card { transition: none; } }
        /* ===== responsivo do mata-mata ===== */
        .po-col, .po-center, .po-big, .po-match { min-width: 0; }
        .po-champname { max-width: 100%; overflow-wrap: anywhere; }
        @media (max-width: 900px), (max-aspect-ratio: 1/1) {
            #po { padding: 2.2vh 4vw 3vh; overflow-y: auto; overflow-x: hidden; }
            .po-head { margin-bottom: 2.2vh; font-size: clamp(12px, 3.4vw, 20px); }
            .po-bracket, .po-generic { grid-template-columns: 1fr; grid-auto-flow: row; grid-auto-columns: auto; align-content: start; gap: 2.2vh; }
            .po-bracket > .po-col:first-child { order: 1; }
            .po-bracket > .po-col:last-child { order: 2; }
            .po-bracket > .po-center { order: 3; }
            .po-box { padding: 1.4vh 3.5vw; }
            .po-name { font-size: clamp(16px, 5vw, 28px); }
            .po-score { font-size: clamp(20px, 6.5vw, 34px); }
            .po-seed, .po-tag { font-size: clamp(11px, 3vw, 15px); }
            .po-strip { flex-direction: column; align-items: flex-start; gap: 1vh; margin-top: 2.4vh; }
            .po-bigname { font-size: clamp(20px, 6.5vw, 34px); }
            .po-sub { font-size: clamp(12px, 3.4vw, 18px); }
            .po-final { grid-template-columns: 1fr; gap: 1.6vh; margin-bottom: 2vh; }
            .po-big { padding: 2.2vh 5vw; }
            .po-bigscore { font-size: clamp(26px, 9vw, 48px); }
            .po-trophy { font-size: clamp(36px, 10vw, 64px); }
            .po-trophy img { height: clamp(36px, 10vw, 64px); }
            .po-trophy.big { font-size: clamp(64px, 24vw, 120px); }
            .po-trophy.big img { height: clamp(64px, 24vw, 120px); }
            .po-champname { font-size: clamp(32px, 11vw, 64px); }
            .po-prize { font-size: clamp(14px, 4vw, 20px); padding: 1vh 4vw; }
            .po-draw { justify-content: flex-start; gap: 3.5vh; padding-top: 1vh; }
            .po-pairrow { gap: 2vw; }
            .po-card { width: 38vw; height: min(22vh, 40vw); }
            .po-back span { font-size: clamp(26px, 9vw, 56px); }
            .po-back small, .po-front small { font-size: clamp(10px, 2.8vw, 14px); }
            .po-front strong { font-size: clamp(14px, 4.6vw, 24px); max-width: 90%; text-align: center; overflow-wrap: anywhere; }
            .po-x { font-size: clamp(22px, 7vw, 40px); }
        }
        /* ===== mata-mata de 8 jogadores ===== */
        .po-svg { flex: 1; min-height: 0; display: flex; align-items: center; justify-content: center; }
        .po-svg .bk-svg { width: min(100%, 1180px); max-height: 100%; height: auto; }
        .po-ties { margin-top: 2vh; font-size: clamp(13px, 2.2vh, 24px); }
        .po-center { align-self: center; margin-top: 2vh; }
        .po-trophy-img { height: clamp(110px, 26vh, 260px); width: auto; }
        .po-draw { display: grid; grid-template-columns: repeat(2, 1fr); gap: 3vh 3vw; align-content: center; justify-items: center; }
        .po-draw .po-card { width: min(17vw, 250px); height: min(17vh, 170px); }
        .po-draw .po-back span { font-size: clamp(28px, 7vh, 72px); }
        .po-draw .po-front strong { font-size: clamp(16px, min(3.4vh, 2.4vw), 36px); max-width: 90%; text-align: center; overflow-wrap: anywhere; }
        .po-bye .po-front { border-color: var(--line); }
        .po-bye .po-front strong { color: var(--muted); font-style: italic; }
        @media (max-width: 900px), (max-aspect-ratio: 1/1) {
            .po-draw { grid-template-columns: 1fr; gap: 2vh; }
            .po-draw .po-card { width: 36vw; height: min(13vh, 30vw); }
            .po-svg .bk-svg { width: 100%; }
            .po-trophy-img { height: clamp(90px, 22vw, 150px); }
        }
    </style>
</head>
<body>

@if (! $season)
    <div class="msg">
        <p>Ainda não há nenhuma temporada.</p>
        <p>Cria uma no painel de gestão para o ecrã de TV funcionar.</p>
    </div>
@else
    <header>
        <div>
            <div class="brand">@if ($tvLogo = \App\Support\Icons::url('ball'))<img src="{{ $tvLogo }}" alt="" width="44" height="44" style="object-fit: contain; vertical-align: middle;">@else<x-brand-mark :size="44" style="vertical-align: middle;" />@endif {{ \App\Support\CurrentHouse::get()?->name ?? 'Casa do Game' }}</div>
            <div class="season" id="season"></div>
        </div>
        <div class="meta">
            <span class="dot" id="dot"></span><span id="stamp">A carregar…</span>
        </div>
    </header>

    <div class="banner" id="banner" hidden></div>

    <main>
        <section class="panel">
            <h2>Classificação</h2>
            <table class="standings" id="standings">
                <thead>
                    <tr>
                        <th>#</th><th style="text-align:left">Jogador</th>
                        <th>J</th><th>V</th><th>E</th><th>D</th><th>DG</th><th>Pts</th>
                    </tr>
                </thead>
                <tbody id="rows"></tbody>
            </table>
        </section>

        <div class="side">
            <section class="panel">
                <h2>Últimos resultados</h2>
                <ul class="list" id="recent"></ul>
            </section>
            <section class="panel">
                <h2>Próximos jogos</h2>
                <ul class="list" id="upcoming"></ul>
            </section>
        </div>
    </main>

    <div class="hint">Duplo clique para ecrã inteiro</div>
    <div id="po"></div>

    @php
        $tvIcons = [
            'flag'   => \App\Support\Icons::html('flag', '🏁', 32),
            'trophy' => \App\Support\Icons::html('trophy', '🏆', 32),
        ];
    @endphp

    <script>
        const dataUrl = @json($dataUrl);
        const initial = @json($payload);
        const icons = @json($tvIcons);
        const POLL_MS = 20000;

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));

        function gd(n) {
            if (n > 0) return '<span class="pos-gd">+' + n + '</span>';
            if (n < 0) return '<span class="neg-gd">' + n + '</span>';
            return '0';
        }

        function render(d) {
            document.getElementById('season').textContent = d.season;

            const banner = document.getElementById('banner');
            if (d.closed && d.champion) {
                banner.innerHTML = icons.flag + ' Temporada encerrada · Campeão: <strong>' + esc(d.champion) + '</strong> ' + icons.trophy;
                banner.hidden = false;
            } else {
                banner.hidden = true;
            }

            document.getElementById('standings').style.setProperty('--rows', d.table.length + 1);

            document.getElementById('rows').innerHTML = d.table.length
                ? d.table.map((r) => `
                    <tr class="p${r.position}">
                        <td class="pos">${r.position}</td>
                        <td class="name">${r.logo ? '<img class="logo" src="' + esc(r.logo) + '" alt="">' : ''}${esc(r.name)}${r.nickname ? '<span class="nick">' + esc(r.nickname) + '</span>' : ''}</td>
                        <td>${r.played}</td><td>${r.wins}</td><td>${r.draws}</td><td>${r.losses}</td>
                        <td>${gd(r.goal_difference)}</td>
                        <td class="pts">${r.points}</td>
                    </tr>`).join('')
                : '<tr><td colspan="8" class="empty">Ainda não há jogos realizados.</td></tr>';

            document.getElementById('recent').innerHTML = d.recent.length
                ? d.recent.map((f) => `
                    <li>
                        <span class="t r">${esc(f.home)}</span>
                        <span class="sc">${f.home_score} - ${f.away_score}</span>
                        <span class="t">${esc(f.away)}</span>
                    </li>`).join('')
                : '<li class="none">Sem resultados ainda</li>';

            document.getElementById('upcoming').innerHTML = d.upcoming.length
                ? d.upcoming.map((f) => `
                    <li>
                        <span class="t r">${esc(f.home)}</span>
                        <span class="vs">vs</span>
                        <span class="t">${esc(f.away)}</span>
                    </li>`).join('')
                : '<li class="none">Nenhum jogo agendado</li>';
        }

        function setStatus(ok) {
            document.getElementById('dot').classList.toggle('off', !ok);
            document.getElementById('stamp').textContent = ok
                ? 'Actualizado às ' + new Date().toLocaleTimeString('pt-PT', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
                : 'Sem ligação · a tentar de novo';
        }

        async function refresh() {
            try {
                const res = await fetch(dataUrl, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (!res.ok) throw new Error(res.status);
                render(await res.json());
                setStatus(true);
            } catch (e) {
                setStatus(false);
            }
        }

        render(initial);
        setStatus(true);
        setInterval(refresh, POLL_MS);

        document.addEventListener('dblclick', () => {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        });
    </script>
    <link rel="stylesheet" href="{{ asset('css/bracket.css') }}">
    <script src="{{ asset('js/bracket.js') }}"></script>
    <script src="{{ asset('js/tv-playoffs.js') }}"></script>
@endif

</body>
</html>
