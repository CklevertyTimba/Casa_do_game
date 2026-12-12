/* Ecrã de TV do mata-mata (8 jogadores): sorteio, quartos, semi-finais, finalistas e campeão.
   Liga-se ao render() da TV e cobre a classificação enquanto há mata-mata. O diagrama vem de bracket.js. */
(function () {
    'use strict';

    var root = document.getElementById('po');
    var B = window.CasaBracket;
    if (!root || !B) { return; }

    var T = window.POTiming || { start: 1200, step: 1100, end: 4000 };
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

    function wrap(svg) { return '<div class="po-svg">' + svg + '</div>'; }

    // ---------- Tela 1: quartos ----------
    function quartersHtml(p) {
        return head('QUARTOS DE FINAL', 'AO VIVO') + wrap(B.svg(p.bracket, 'full', p.trophy_url));
    }

    // ---------- Tela 2: semi-finais ----------
    function semisHtml(p) {
        return head('SEMI-FINAIS', 'AO VIVO') + wrap(B.svg(p.bracket, 'semis', p.trophy_url)) +
            '<div class="po-ties">' + B.tiesHtml(p.bracket) + '</div>';
    }

    // ---------- Tela 3: os dois finalistas ----------
    function finalistsHtml(p) {
        var played = p.bracket.final.played;
        return head('A FINAL', played ? 'TERMINADA' : 'A AGUARDAR RESULTADO') + wrap(B.svg(p.bracket, 'finalists', p.trophy_url)) +
            (p.prize ? '<div class="po-prize po-center">Prémio: ' + esc(p.prize) + '</div>' : '') +
            (p.bracket.final.pens ? '<div class="po-note">Pénaltis ' + esc(p.bracket.final.pens) + '</div>' : '');
    }

    // ---------- Tela 4: campeão ----------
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
        var b = p.bracket, name = b.champion ? b.champion.name : '—';
        return confetti() + head('CAMPEÃO DA TEMPORADA', '') +
            '<div class="po-champ"><img class="po-trophy-img" src="' + esc(p.trophy_url) + '" alt="">' +
            '<div class="po-champname">' + esc(name) + '</div><div class="po-sub gold">Campeão</div>' +
            (b.final_text ? '<div class="po-sub">' + esc(b.final_text) + '</div>' : '') +
            (p.prize ? '<div class="po-prize">' + esc(p.prize) + '</div>' : '') + '</div>';
    }

    // ---------- Sorteio: 8 cartas, 4 jogos ----------
    function drawHtml(p) {
        var cards = p.draw_order.map(function (c) {
            if (c.bye) {
                return '<div class="po-card flip po-bye"><div class="po-face po-back"></div>' +
                    '<div class="po-face po-front"><strong>Folga</strong><small>passa directo</small></div></div>';
            }
            return '<div class="po-card"><div class="po-face po-back"><span>' + c.seed + 'º</span><small>LUGAR</small></div>' +
                '<div class="po-face po-front"><strong>' + esc(c.name) + '</strong><small>' + c.seed + 'º lugar</small></div></div>';
        });
        var pairs = '';
        for (var i = 0; i < 4; i++) {
            pairs += '<div class="po-pair"><div class="po-tag green">JOGO ' + (i + 1) + '</div><div class="po-pairrow">' +
                cards[2 * i] + '<span class="po-x">×</span>' + cards[2 * i + 1] + '</div></div>';
        }
        return head('SORTEIO DO MATA-MATA', '') + '<div class="po-draw">' + pairs + '</div>';
    }

    function startReveal(p) {
        reveal = p.draw_key;
        root.innerHTML = drawHtml(p);
        lastHtml = '';
        root.classList.add('on');
        var cards = root.querySelectorAll('.po-card:not(.po-bye)'), i = 0;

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
        var html = screen === 'quarters' ? quartersHtml(p) : screen === 'semis' ? semisHtml(p)
            : screen === 'finalists' ? finalistsHtml(p) : screen === 'champion' ? championHtml(p) : '';
        if (!html) { hide(); return; }
        if (html !== lastHtml) { root.innerHTML = html; lastHtml = html; }
        root.classList.add('on');
    }

    function apply(d) {
        latest = d;
        var p = d && d.playoffs;

        if (reveal) { return; }                       // não interrompe o sorteio
        if (!p || !p.screen) { hide(); return; }

        if (p.screen === 'quarters' && p.drawn_recent && p.draw_key && !seen[p.draw_key] && p.draw_order && p.draw_order.length === 8) {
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
