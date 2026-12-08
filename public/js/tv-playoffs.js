/* Ecrã de TV: sorteio, mata-mata, final e campeão. Liga-se ao render() da TV e cobre a classificação quando há mata-mata. */
(function () {
    'use strict';

    var root = document.getElementById('po');
    if (!root) { return; }

    var T = window.POTiming || { start: 1200, step: 1700, end: 4000 };
    var esc = function (s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    };

    var seen = {};
    try { seen = JSON.parse(localStorage.getItem('po_seen') || '{}'); } catch (e) { seen = {}; }
    var latest = null, reveal = null, lastHtml = '';

    function markSeen(key) {
        seen[key] = true;
        try { localStorage.setItem('po_seen', JSON.stringify(seen)); } catch (e) { /* sem armazenamento */ }
    }

    function head(title, status) {
        return '<div class="po-head"><span>' + esc(title) + '</span><span class="po-status">' + esc(status) + '</span></div>';
    }

    function sideBox(s) {
        var cls = 'po-box' + (s.win === true ? ' win' : '') + (s.win === false ? ' lose' : '') + (s.tbd ? ' tbd' : '');
        return '<div class="' + cls + '"><div class="po-who">' +
            (s.seed ? '<span class="po-seed">' + s.seed + '.º</span>' : '') +
            '<span class="po-name">' + esc(s.name) + '</span></div>' +
            '<span class="po-score">' + (s.score == null ? '–' : s.score) + '</span></div>';
    }

    function match(m) {
        return '<div class="po-match"><div class="po-tag">' + esc(m.label) + (m.pens ? ' · pén. ' + esc(m.pens) : '') + '</div>' +
            sideBox(m.home) + sideBox(m.away) + '</div>';
    }

    function round(p, key) {
        for (var i = 0; i < p.rounds.length; i++) { if (p.rounds[i].key === key) { return p.rounds[i]; } }
        return null;
    }

    // ---------- Mata-mata ----------
    function bracketHtml(p) {
        var r1 = round(p, 'r1'), semi = round(p, 'semi'), fin = round(p, 'final');
        var f = fin ? fin.matches[0] : null;
        var semiMatch = semi ? semi.matches[0] : null;
        var semiReady = semiMatch && !semiMatch.home.tbd && !semiMatch.away.tbd;
        var body;

        if (p.k === 4 && r1 && r1.matches.length === 2 && semiMatch) {
            body = '<div class="po-bracket"><div class="po-col">' + match(r1.matches[0]) + '</div>' +
                '<div class="po-center">' + match(semiMatch) + '</div>' +
                '<div class="po-col">' + match(r1.matches[1]) + '</div></div>';
        } else {
            body = '<div class="po-bracket po-generic">' + p.rounds.filter(function (r) { return r.key !== 'final'; }).map(function (r) {
                return '<div class="po-col"><div class="po-tag">' + esc(r.title) + '</div>' + r.matches.map(match).join('') + '</div>';
            }).join('') + '</div>';
        }

        var waiting = f ? (f.away.tbd ? 'à espera do vencedor da meia-final' : esc(f.home.name) + ' espera ' + esc(f.away.name)) : '';
        var strip = f ? '<div class="po-strip"><div><div class="po-tag gold">1.º LUGAR</div><div class="po-bigname">' + esc(f.home.name) +
            '</div></div><div class="po-sub">' + waiting + '</div></div>' : '';

        return head(p.k === 4 ? (semiReady ? 'MATA-MATA · RODADA 2 DE 2' : 'MATA-MATA · RODADA 1 DE 2') : 'MATA-MATA', 'AO VIVO') + body + strip;
    }

    // ---------- Final ----------
    function finalHtml(p) {
        var fin = round(p, 'final'), f = fin ? fin.matches[0] : null;
        if (!f) { return ''; }
        var played = f.home.score != null;
        var score = function (s) { return played ? '<div class="po-bigscore' + (s.win ? ' win' : '') + '">' + s.score + '</div>' : ''; };
        return head('A FINAL', played ? 'TERMINADA' : 'A AGUARDAR RESULTADO') +
            '<div class="po-final">' +
            '<div class="po-big gold"><div class="po-tag gold">1.º LUGAR</div><div class="po-bigname">' + esc(f.home.name) + '</div><div class="po-sub">directo à final</div>' + score(f.home) + '</div>' +
            '<div class="po-big"><div class="po-tag gold">PRÉMIO</div><div class="po-trophy">' + (p.trophy || '') + '</div><div class="po-bigname">' + esc(p.prize || 'Troféu') + '</div></div>' +
            '<div class="po-big win"><div class="po-tag green">VENCEDOR DO MATA-MATA</div><div class="po-bigname">' + esc(f.away.name) + '</div><div class="po-sub">venceu a meia-final</div>' + score(f.away) + '</div>' +
            '</div>' + (f.pens ? '<div class="po-note">Pénaltis ' + esc(f.pens) + '</div>' : '');
    }

    // ---------- Campeão ----------
    function confetti() {
        var colors = ['#F5B301', '#22C55E', '#60A5FA', '#F43F5E', '#EAF1FB'], out = '', seed = 7;
        for (var i = 0; i < 70; i++) {
            seed = (seed * 9301 + 49297) % 233280;
            var r = seed / 233280;
            out += '<i style="left:' + Math.round(r * 100) + '%;background:' + colors[i % 5] + ';animation-duration:' + (5 + (i % 7)) + 's;animation-delay:-' + (i % 9) + 's"></i>';
        }
        return '<div class="po-confetti">' + out + '</div>';
    }

    function championHtml(p) {
        var fin = round(p, 'final'), f = fin ? fin.matches[0] : null;
        var line = f ? esc(f.home.name) + ' ' + f.home.score + ' – ' + f.away.score + ' ' + esc(f.away.name) + (f.pens ? ' (pén. ' + esc(f.pens) + ')' : '') : '';
        return confetti() + head('CAMPEÃO DA TEMPORADA', '') +
            '<div class="po-champ"><div class="po-trophy big">' + (p.trophy || '') + '</div><div class="po-champname">' + esc(p.champion) + '</div>' +
            '<div class="po-sub gold">Campeão da temporada</div>' + (line ? '<div class="po-sub">Final: ' + line + '</div>' : '') +
            (p.prize ? '<div class="po-prize">' + esc(p.prize) + '</div>' : '') + '</div>';
    }

    // ---------- Sorteio ----------
    function drawHtml(p) {
        var cards = p.draw_order.map(function (c) {
            return '<div class="po-card"><div class="po-face po-back"><span>' + c.seed + '.º</span><small>LUGAR</small></div>' +
                '<div class="po-face po-front"><strong>' + esc(c.name) + '</strong><small>' + c.seed + '.º lugar</small></div></div>';
        });
        var pair = function (label, a, b) {
            return '<div class="po-pair"><div class="po-tag green">' + label + '</div><div class="po-pairrow">' + a + '<span class="po-x">×</span>' + b + '</div></div>';
        };
        return head('SORTEIO DO MATA-MATA', '') + '<div class="po-draw">' + pair('JOGO 1', cards[0], cards[1]) + pair('JOGO 2', cards[2], cards[3]) + '</div>';
    }

    function startReveal(p) {
        reveal = p.draw_key;
        root.innerHTML = drawHtml(p);
        lastHtml = '';
        root.classList.add('on');
        var cards = root.querySelectorAll('.po-card'), i = 0;

        function next() {
            if (!reveal) { return; }
            if (i < cards.length) {
                cards[i].classList.add('flip');
                i++;
                setTimeout(next, T.step);
            } else {
                setTimeout(function () {
                    markSeen(p.draw_key);
                    reveal = null;
                    if (latest) { apply(latest); }
                }, T.end);
            }
        }
        setTimeout(next, T.start);
    }

    // ---------- Controlo ----------
    function hide() { root.classList.remove('on'); lastHtml = ''; root.innerHTML = ''; }

    function show(screen, p) {
        var html = screen === 'bracket' ? bracketHtml(p) : screen === 'final' ? finalHtml(p) : screen === 'champion' ? championHtml(p) : '';
        if (!html) { hide(); return; }
        if (html !== lastHtml) { root.innerHTML = html; lastHtml = html; }
        root.classList.add('on');
    }

    function apply(d) {
        latest = d;
        var p = d && d.playoffs;

        if (reveal) { return; }                       // não interrompe o sorteio
        if (!p || !p.screen) { hide(); return; }

        if (p.screen === 'bracket' && p.k === 4 && p.drawn_recent && p.draw_key && !seen[p.draw_key] &&
            p.draw_order && p.draw_order.length === 4) {
            startReveal(p);
            return;
        }
        show(p.screen, p);
    }

    var original = window.render;
    if (typeof original === 'function') {
        window.render = function (d) { original(d); apply(d); };
    }
    if (typeof initial !== 'undefined') { apply(initial); }
})();
