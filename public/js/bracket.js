/* Diagrama do mata-mata em SVG: quartos, semi-finais (2 rodadas) e final, com o troféu ao centro.
   É um único desenho que se ajusta à largura do ecrã, por isso fica igual no telemóvel, no computador e na TV. */
(function (global) {
    'use strict';

    var C = { box: '#12294A', stroke: '#1B3156', line: '#3A5A8C', text: '#EAF1FB', muted: '#8FA3BF', green: '#22C55E', gold: '#F5B301' };
    var FONT = "'Segoe UI', system-ui, -apple-system, Roboto, 'Helvetica Neue', Arial, sans-serif";

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // Nomes compridos: só o primeiro nome; se ainda não couber, corta com "…".
    function short(name, max) {
        name = String(name == null ? '' : name).trim();
        if (name.length <= max) { return name; }
        var first = name.split(/\s+/)[0];
        if (first.length <= max) { return first; }
        return first.slice(0, Math.max(1, max - 1)) + '…';
    }

    function text(x, y, s, size, fill, weight, anchor, italic) {
        return '<text x="' + x + '" y="' + y + '" font-size="' + size + '" fill="' + fill + '" font-weight="' + (weight || 500) +
            '" text-anchor="' + (anchor || 'start') + '"' + (italic ? ' font-style="italic"' : '') + '>' + esc(s) + '</text>';
    }

    function line(d) { return '<path d="' + d + '" fill="none" stroke="' + C.line + '" stroke-width="1.3" stroke-linejoin="round"/>'; }

    // ----- uma linha de jogador dentro de um jogo dos quartos -----
    function qRow(x, y, w, h, s) {
        var o = '', cy = y + h / 2 + 3.6;

        if (s.win === true) { o += '<rect x="' + (x + 1.5) + '" y="' + (y + 3) + '" width="2.4" height="' + (h - 6) + '" rx="1.2" fill="' + C.green + '"/>'; }
        if (s.bye) { return o + text(x + 8, cy, 'Folga', 9.5, C.muted, 500, 'start', true); }
        if (s.tbd) { return o + text(x + 8, cy, '—', 10, C.muted, 500, 'start'); }

        var seed = s.seed ? s.seed + 'º' : '';
        var nx = x + (seed ? 15 : 7);
        var max = Math.floor((w - (nx - x) - (s.score != null ? 13 : 5)) / 5.4);

        o += '<g' + (s.win === false ? ' opacity=".5"' : '') + '>';
        if (seed) { o += text(x + 5, cy, seed, 7.5, C.muted, 600); }
        o += text(nx, cy, short(s.name, max), 10, C.text, 700);
        if (s.score != null) { o += text(x + w - 5, cy, s.score, 10.5, s.win ? C.green : C.text, 800, 'end'); }
        return o + '</g>';
    }

    function qBox(x, y, w, m) {
        var h = 20;
        return '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + (2 * h) + '" rx="5" fill="' + C.box + '" stroke="' + C.stroke + '"/>' +
            '<line x1="' + x + '" x2="' + (x + w) + '" y1="' + (y + h) + '" y2="' + (y + h) + '" stroke="' + C.stroke + '"/>' +
            qRow(x, y, w, h, m.a) + qRow(x, y + h, w, h, m.b);
    }

    // ----- caixa de um jogador (vencedor dos quartos, semi-finalista, finalista) -----
    function box(x, y, w, h, s, size, noSeed) {
        size = size || 10;
        var stroke = s.win === true ? C.green : C.stroke;
        var o = '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" rx="6" fill="' + C.box + '" stroke="' + stroke + '"' + (s.win === true ? ' stroke-width="1.6"' : '') + '/>';
        var cy = y + h / 2 + size * 0.36;

        if (s.tbd) { return o + text(x + w / 2, cy, '—', size, C.muted, 500, 'middle'); }

        var seed = (s.seed && !noSeed) ? s.seed + 'º' : '';
        var nx = x + (seed ? 8 + size * 1.5 : 6);
        var max = Math.floor((w - (nx - x) - (s.score != null ? size * 1.6 : 5)) / (size * 0.55));

        o += '<g' + (s.win === false ? ' opacity=".55"' : '') + '>';
        if (seed) { o += text(x + 6, cy, seed, size * 0.8, C.muted, 600); }
        o += text(nx, cy, short(s.name, max), size, C.text, 700);
        if (s.score != null) { o += text(x + w - 6, cy, s.score, size * 1.05, s.win ? C.green : C.text, 800, 'end'); }
        return o + '</g>';
    }

    // Finalista (caixa estreita): nome em cima, posição ou resultado em baixo.
    function fBox(x, y, w, h, s) {
        var stroke = s.win === true ? C.green : C.stroke;
        var o = '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" rx="6" fill="' + C.box + '" stroke="' + stroke + '"' + (s.win === true ? ' stroke-width="1.6"' : '') + '/>';

        if (s.tbd) { return o + text(x + w / 2, y + h / 2 + 3.5, '—', 10, C.muted, 500, 'middle'); }

        o += '<g' + (s.win === false ? ' opacity=".55"' : '') + '>';
        o += text(x + w / 2, y + 15, short(s.name, 7), 9.5, C.text, 700, 'middle');
        o += s.score != null ? text(x + w / 2, y + 29, s.score, 11, s.win ? C.green : C.text, 800, 'middle')
                             : text(x + w / 2, y + 28, s.seed ? s.seed + 'º' : '', 8.5, C.muted, 600, 'middle');
        return o + '</g>';
    }

    function label(x, y, s) { return text(x, y, s, 8, C.muted, 700, 'middle'); }

    // Largura base 358: quanto mais estreito, maior fica a letra quando o desenho encolhe para o ecrã do telemóvel.
    var VW = 358, QW = 68, WW = 54, FW = 42, G = 6, MID = VW / 2;

    // mode: 'full' (quartos), 'semis' (semi-finais) ou 'finalists' (final)
    function svg(m, mode, trophy) {
        mode = mode || 'full';
        var H = mode === 'finalists' ? 232 : 276;
        var o = '<svg class="bk-svg" viewBox="0 0 ' + VW + ' ' + H + '" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Mata-mata" style="font-family:' + FONT + '">';

        if (mode === 'finalists') {
            if (trophy) { o += '<image href="' + esc(trophy) + '" x="' + (MID - 60) + '" y="6" width="120" height="120" preserveAspectRatio="xMidYMid meet"/>'; }
            o += line('M140 183 H' + (VW - 140)) + label(MID, 175, 'FINAL');
            [[0, m.fin[0]], [VW - 140, m.fin[1]]].forEach(function (p) {
                var s = p[1], x = p[0];
                o += '<rect x="' + x + '" y="152" width="140" height="62" rx="8" fill="' + C.box + '" stroke="' + (s.win === true ? C.green : C.stroke) + '"' + (s.win === true ? ' stroke-width="1.8"' : '') + '/>';
                if (s.tbd) { o += text(x + 70, 188, 'A definir', 12, C.muted, 500, 'middle', true); return; }
                o += text(x + 9, 172, s.seed ? s.seed + 'º lugar' : '', 8.5, C.muted, 600);
                o += text(x + 9, 193, short(s.name, 12), 15, C.text, 800);
                if (s.nick) { o += text(x + 9, 207, short(s.nick, 17), 8.5, C.muted, 500); }
                if (s.score != null) { o += text(x + 131, 200, s.score, 22, s.win ? C.green : C.text, 800, 'end'); }
            });
            return o + '</svg>';
        }

        if (trophy) { o += '<image href="' + esc(trophy) + '" x="' + (MID - 48) + '" y="2" width="96" height="96" preserveAspectRatio="xMidYMid meet"/>'; }

        var fl = MID - 2 - FW, fr = MID + 2;          // caixas dos finalistas, lado a lado
        var wl = QW + G, wr = VW - QW - G - WW;       // colunas dos vencedores dos quartos

        if (mode === 'semis') {
            var BW = 100, rx = VW - BW;
            [[0, 98, m.semis[0].a, 'l'], [0, 162, m.semis[0].b, 'l'], [rx, 98, m.semis[1].a, 'r'], [rx, 162, m.semis[1].b, 'r']].forEach(function (p) {
                o += box(p[0], p[1], BW, 40, p[2], 11);
                var cy = p[1] + 20, mid = p[3] === 'l' ? (BW + fl) / 2 : (rx + fr + FW) / 2;
                o += p[3] === 'l' ? line('M' + BW + ' ' + cy + ' H' + mid + ' V150 H' + fl) : line('M' + rx + ' ' + cy + ' H' + mid + ' V150 H' + (fr + FW));
            });
            o += label(BW / 2, 90, 'SEMI-FINAL 1') + label(VW - BW / 2, 90, 'SEMI-FINAL 2');
        } else {
            var qy = [40, 220, 40, 220], wc = [116, 184, 116, 184];
            for (var i = 0; i < 4; i++) {
                var left = i < 2, qx = left ? 0 : VW - QW, wx = left ? wl : wr, qc = qy[i] + 20;
                o += qBox(qx, qy[i], QW, m.quarters[i]);
                o += left ? line('M' + QW + ' ' + qc + ' H' + (QW + G / 2) + ' V' + wc[i] + ' H' + wl)
                          : line('M' + (VW - QW) + ' ' + qc + ' H' + (VW - QW - G / 2) + ' V' + wc[i] + ' H' + (wr + WW));
                o += box(wx, wc[i] - 14, WW, 28, m.qwin[i], 9.5, true);
                o += left ? line('M' + (wl + WW) + ' ' + wc[i] + ' H' + (fl - 3.5) + ' V150 H' + fl)
                          : line('M' + wr + ' ' + wc[i] + ' H' + (fr + FW + 3.5) + ' V150 H' + (fr + FW));
            }
            o += label(QW / 2, 28, 'QUARTOS') + label(VW - QW / 2, 28, 'QUARTOS') + label(wl + WW / 2, 94, 'SEMI-FINAIS') + label(wr + WW / 2, 94, 'SEMI-FINAIS');
        }

        o += fBox(fl, 132, FW, 36, m.fin[0]) + fBox(fr, 132, FW, 36, m.fin[1]) + line('M' + (fl + FW) + ' 150 H' + fr) + label(MID, 184, 'FINAL');
        return o + '</svg>';
    }

    // ----- as duas rodadas de cada semi-final -----
    function tieRow(s, pts) {
        var cls = s.tbd ? ' tbd' : (s.win === true ? ' win' : '');
        return '<div class="bk-tie-row' + cls + '"><span>' + (s.tbd ? 'A definir' : (s.seed ? s.seed + 'º ' : '') + esc(s.name)) + '</span><b>' + (pts == null ? '' : pts + (pts === 1 ? ' pt' : ' pts')) + '</b></div>';
    }

    function tiesHtml(m) {
        return '<div class="bk-ties">' + m.semis.map(function (t, i) {
            var legs = t.legs.map(function (l, k) {
                return '<span><b>Rodada ' + (k + 1) + '</b> ' + (l.played ? esc(l.a) + '–' + esc(l.b) : 'por jogar') + '</span>';
            }).join('');
            return '<div class="bk-tie"><div class="bk-tie-title">Semi-final ' + (i + 1) + '</div>' +
                tieRow(t.a, t.a.score) + tieRow(t.b, t.b.score) +
                '<div class="bk-legs">' + legs + '</div>' +
                (t.pens ? '<div class="bk-pens">Pénaltis ' + esc(t.pens) + '</div>' : '') + '</div>';
        }).join('') + '</div>';
    }

    function mount(el) {
        var m;
        try { m = JSON.parse(el.getAttribute('data-model')); } catch (e) { return; }
        var ties = m.semis.some(function (t) { return !t.a.tbd && !t.b.tbd; });
        el.innerHTML = svg(m, 'full', el.getAttribute('data-trophy')) + (ties ? tiesHtml(m) : '');
    }

    function init() { Array.prototype.forEach.call(document.querySelectorAll('.js-bracket'), mount); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }

    global.CasaBracket = { svg: svg, tiesHtml: tiesHtml, mount: mount, short: short };
})(window);
