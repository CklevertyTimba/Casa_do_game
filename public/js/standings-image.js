/* Definições da casa: gera a imagem (PNG/JPG) da classificação no próprio browser e descarrega-a ou partilha-a. */
(function () {
    'use strict';

    var card = document.getElementById('exportCard');
    if (!card) { return; }

    var SCALE = 2;                 // 1080 px lógicos -> 2160 px reais (nítida em qualquer ecrã)
    var W = 1080;
    var FONT = '"Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial, sans-serif';
    var C = { bg1: '#0A1628', bg2: '#0F2240', card: '#0E1E38', row: '#12294A', line: '#1B3156', text: '#EAF1FB', muted: '#8FA3BF',
              gold: '#F5B301', silver: '#C0C7D1', bronze: '#CD7F32', green: '#22C55E', red: '#F87171', sky: '#60A5FA', accent: '#12A06A' };

    var select = document.getElementById('exportSeason');
    var msg = document.getElementById('exportMsg');
    var preview = document.getElementById('exportPreview');
    var buttons = card.querySelectorAll('[data-format]');
    var shareBtn = document.getElementById('exportShare');

    // ---------- utilitários de desenho ----------
    function rrect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    function fit(ctx, text, maxW) {
        text = String(text == null ? '' : text);
        if (ctx.measureText(text).width <= maxW) { return text; }
        while (text.length > 1 && ctx.measureText(text + '…').width > maxW) { text = text.slice(0, -1); }
        return text + '…';
    }

    function txt(ctx, s, x, y, font, color, align) {
        ctx.font = font; ctx.fillStyle = color; ctx.textAlign = align || 'left'; ctx.textBaseline = 'middle';
        ctx.fillText(s, x, y);
    }

    function initials(name) {
        var p = String(name || '?').trim().split(/\s+/);
        return ((p[0] || '?')[0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase();
    }

    function hue(name) {
        var h = 0;
        for (var i = 0; i < name.length; i++) { h = (h * 31 + name.charCodeAt(i)) % 360; }
        return h;
    }

    // As imagens têm de vir do mesmo endereço da página, senão o browser "suja" o canvas e não deixa exportar.
    function sameOrigin(u) {
        try { return location.origin + new URL(u, location.href).pathname; } catch (e) { return null; }
    }

    function loadImage(url) {
        return new Promise(function (resolve) {
            var u = url ? sameOrigin(url) : null;
            if (!u) { resolve(null); return; }
            var img = new Image();
            var done = false;
            var finish = function (v) { if (!done) { done = true; resolve(v); } };
            img.onload = function () { finish(img); };
            img.onerror = function () { finish(null); };
            setTimeout(function () { finish(null); }, 6000);
            img.src = u;
        });
    }

    function cover(ctx, img, x, y, size) {
        var s = Math.min(img.width, img.height);
        ctx.drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, x, y, size, size);
    }

    function contain(ctx, img, x, y, size) {
        var k = Math.min(size / img.width, size / img.height);
        var w = img.width * k, h = img.height * k;
        ctx.drawImage(img, x + (size - w) / 2, y + (size - h) / 2, w, h);
    }

    // ---------- a imagem ----------
    function render(data) {
        var rows = data.rows || [];
        var urls = [];
        rows.forEach(function (r) { urls.push(r.photo, r.logo); });

        return Promise.all(urls.map(loadImage)).then(function (imgs) {
            var CARD_TOP = 190, HEAD_H = 62, ROW_H = 86;
            var tableH = HEAD_H + Math.max(rows.length, 1) * ROW_H + 16;
            var legend = data.playoffs && rows.length > 0;
            var H = CARD_TOP + tableH + 120;

            var canvas = document.createElement('canvas');
            canvas.width = W * SCALE; canvas.height = H * SCALE;
            var ctx = canvas.getContext('2d');
            ctx.scale(SCALE, SCALE);

            // fundo
            var g = ctx.createLinearGradient(0, 0, 0, H);
            g.addColorStop(0, C.bg2); g.addColorStop(1, C.bg1);
            ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
            var glow = ctx.createRadialGradient(W / 2, -60, 40, W / 2, -60, 620);
            glow.addColorStop(0, 'rgba(18,160,106,.30)'); glow.addColorStop(1, 'rgba(18,160,106,0)');
            ctx.fillStyle = glow; ctx.fillRect(0, 0, W, 520);

            // marca
            var mg = ctx.createLinearGradient(48, 48, 112, 112);
            mg.addColorStop(0, '#12A06A'); mg.addColorStop(1, '#0B7A4B');
            ctx.fillStyle = mg; rrect(ctx, 48, 48, 64, 64, 16); ctx.fill();
            ctx.strokeStyle = '#fff'; ctx.lineWidth = 4; ctx.beginPath(); ctx.arc(80, 80, 20, 0, Math.PI * 2); ctx.stroke();
            ctx.fillStyle = '#fff'; ctx.beginPath();
            [[80, 68], [91, 76], [87, 89], [73, 89], [69, 76]].forEach(function (p, i) { i ? ctx.lineTo(p[0], p[1]) : ctx.moveTo(p[0], p[1]); });
            ctx.closePath(); ctx.fill();

            // cabeçalho
            ctx.font = '800 42px ' + FONT;
            txt(ctx, fit(ctx, data.house, 560), 134, 70, '800 42px ' + FONT, C.text);
            ctx.font = '500 26px ' + FONT;
            txt(ctx, fit(ctx, 'Classificação · ' + data.season, 600), 134, 112, '500 26px ' + FONT, C.muted);

            var chip = data.closed ? 'ENCERRADA' : 'EM CURSO';
            ctx.font = '700 18px ' + FONT;
            var cw = ctx.measureText(chip).width + 36;
            ctx.fillStyle = data.closed ? 'rgba(143,163,191,.18)' : 'rgba(34,197,94,.16)';
            rrect(ctx, W - 48 - cw, 50, cw, 36, 18); ctx.fill();
            txt(ctx, chip, W - 48 - cw / 2, 68, '700 18px ' + FONT, data.closed ? C.muted : C.green, 'center');
            txt(ctx, 'Actualizado a ' + data.updated, W - 48, 112, '500 20px ' + FONT, C.muted, 'right');

            // cartão da tabela
            ctx.fillStyle = C.card; rrect(ctx, 40, CARD_TOP, 1000, tableH, 22); ctx.fill();
            ctx.strokeStyle = C.line; ctx.lineWidth = 2; rrect(ctx, 40, CARD_TOP, 1000, tableH, 22); ctx.stroke();

            var cols = [['J', 505], ['V', 565], ['E', 625], ['D', 685], ['GM', 750], ['GS', 815], ['DG', 885], ['PTS', 975]];
            txt(ctx, 'JOGADOR', 126, CARD_TOP + 34, '700 18px ' + FONT, C.muted);
            txt(ctx, '#', 84, CARD_TOP + 34, '700 18px ' + FONT, C.muted, 'center');
            cols.forEach(function (c) { txt(ctx, c[0], c[1], CARD_TOP + 34, '700 18px ' + FONT, C.muted, 'center'); });

            if (rows.length === 0) {
                txt(ctx, 'Ainda sem jogos.', 540, CARD_TOP + HEAD_H + 43, '500 28px ' + FONT, C.muted, 'center');
            }

            rows.forEach(function (r, i) {
                var y = CARD_TOP + HEAD_H + i * ROW_H, cy = y + ROW_H / 2;
                var zone = null;
                if (data.playoffs && r.position === 1) { zone = C.gold; }
                else if (data.playoffs && r.position >= 2 && r.position <= 5) { zone = C.sky; }

                ctx.fillStyle = i % 2 === 0 ? C.row : C.card;
                rrect(ctx, 52, y + 5, 976, ROW_H - 10, 14); ctx.fill();
                if (zone) { ctx.fillStyle = zone; rrect(ctx, 52, y + 14, 6, ROW_H - 28, 3); ctx.fill(); }

                // posição
                var pc = r.position === 1 ? C.gold : r.position === 2 ? C.silver : r.position === 3 ? C.bronze : null;
                ctx.beginPath(); ctx.arc(84, cy, 22, 0, Math.PI * 2);
                if (pc) { ctx.fillStyle = pc; ctx.fill(); } else { ctx.strokeStyle = C.line; ctx.lineWidth = 2; ctx.stroke(); }
                txt(ctx, String(r.position), 84, cy + 1, '800 24px ' + FONT, pc ? '#0A1628' : C.text, 'center');

                // avatar
                var photo = imgs[i * 2], logo = imgs[i * 2 + 1];
                ctx.save(); ctx.beginPath(); ctx.arc(152, cy, 26, 0, Math.PI * 2); ctx.clip();
                if (photo) { cover(ctx, photo, 126, cy - 26, 52); }
                else {
                    ctx.fillStyle = 'hsl(' + hue(r.name) + ',45%,32%)'; ctx.fillRect(126, cy - 26, 52, 52);
                    txt(ctx, initials(r.name), 152, cy + 1, '700 20px ' + FONT, '#fff', 'center');
                }
                ctx.restore();

                // nome e equipa
                ctx.font = '700 28px ' + FONT;
                txt(ctx, fit(ctx, r.name, 270), 194, r.team ? cy - 12 : cy, '700 28px ' + FONT, C.text);
                if (r.team) {
                    var tx = 194;
                    if (logo) { contain(ctx, logo, 194, cy + 6, 24); tx = 224; }
                    ctx.font = '500 20px ' + FONT;
                    txt(ctx, fit(ctx, r.team, 470 - tx), tx, cy + 19, '500 20px ' + FONT, C.muted);
                }

                // números
                var vals = [r.played, r.wins, r.draws, r.losses, r.gf, r.ga];
                for (var k = 0; k < vals.length; k++) { txt(ctx, String(vals[k]), cols[k][1], cy + 1, '500 26px ' + FONT, C.text, 'center'); }
                var gd = r.gd > 0 ? '+' + r.gd : String(r.gd);
                txt(ctx, gd, 885, cy + 1, '600 26px ' + FONT, r.gd > 0 ? C.green : r.gd < 0 ? C.red : C.muted, 'center');
                txt(ctx, String(r.points), 975, cy + 1, '800 34px ' + FONT, r.position === 1 ? C.gold : C.text, 'center');
            });

            // rodapé
            var fy = CARD_TOP + tableH + 52;
            if (legend) {
                ctx.fillStyle = C.gold; ctx.beginPath(); ctx.arc(52, fy, 7, 0, Math.PI * 2); ctx.fill();
                txt(ctx, 'Final directa', 68, fy + 1, '500 20px ' + FONT, C.muted);
                ctx.fillStyle = C.sky; ctx.beginPath(); ctx.arc(232, fy, 7, 0, Math.PI * 2); ctx.fill();
                txt(ctx, 'Mata-mata', 248, fy + 1, '500 20px ' + FONT, C.muted);
            }
            txt(ctx, 'Casa do Game', 52, fy + 44, '700 20px ' + FONT, C.accent);
            txt(ctx, String(data.link || '').replace(/^https?:\/\//, ''), W - 52, fy + 44, '500 20px ' + FONT, C.muted, 'right');

            return canvas;
        });
    }

    // ---------- ficheiro, download e partilha ----------
    function slug(s) {
        return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    }

    function toBlob(canvas, format) {
        return new Promise(function (resolve, reject) {
            canvas.toBlob(function (b) { b ? resolve(b) : reject(new Error('blob')); }, format === 'jpg' ? 'image/jpeg' : 'image/png', 0.92);
        });
    }

    function say(text, bad) {
        msg.textContent = text;
        msg.className = 'small mt-3 ' + (bad ? 'text-danger' : 'text-muted');
    }

    function busy(on) {
        buttons.forEach(function (b) { b.disabled = on; });
        if (shareBtn) { shareBtn.disabled = on; }
    }

    // A partilha de ficheiros só existe em ligações seguras (HTTPS) e em aparelhos que a suportam.
    var canShareFiles = false;
    try {
        canShareFiles = !!(navigator.canShare && navigator.share &&
            navigator.canShare({ files: [new File([''], 'x.png', { type: 'image/png' })] }));
    } catch (e) { canShareFiles = false; }

    // Sem partilha de ficheiros: a imagem fica guardada no aparelho e oferecemos o WhatsApp com o link da classificação.
    function shareFallback(data) {
        msg.className = 'small mt-3 text-muted';
        msg.textContent = 'Imagem guardada no teu aparelho. Este navegador só abre a partilha de ficheiros numa ligação segura (HTTPS). ' +
            'Abre o WhatsApp e escolhe a imagem da galeria. ';
        var a = document.createElement('a');
        a.href = 'https://wa.me/?text=' + encodeURIComponent('Classificação ' + data.house + ' · ' + data.season + '\n' + data.link);
        a.target = '_blank'; a.rel = 'noopener'; a.textContent = 'Abrir o WhatsApp com o link da classificação';
        msg.appendChild(a);
    }

    function run(format, share) {
        busy(true); say('A gerar a imagem…');

        fetch(card.getAttribute('data-url') + '?season=' + encodeURIComponent(select.value), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store'
        })
            .then(function (res) { if (!res.ok) { throw new Error('http'); } return res.json(); })
            .then(function (data) {
                return render(data).then(function (canvas) { return toBlob(canvas, format).then(function (blob) { return { data: data, blob: blob }; }); });
            })
            .then(function (out) {
                var name = 'classificacao-' + slug(out.data.slug) + '-' + slug(out.data.season) + '.' + format;
                var url = URL.createObjectURL(out.blob);
                preview.src = url; preview.classList.remove('d-none');

                if (share && canShareFiles) {
                    var file = new File([out.blob], name, { type: out.blob.type });
                    return navigator.share({ files: [file], title: out.data.house + ' · ' + out.data.season }).then(function () { say('Pronto.'); });
                }

                var a = document.createElement('a');
                a.href = url; a.download = name; document.body.appendChild(a); a.click(); a.remove();

                if (share) { shareFallback(out.data); }
                else { say('Imagem pronta (' + name + '). Se o download não começar, carrega e segura na imagem abaixo para a guardar.'); }
            })
            .catch(function (e) {
                if (e && e.name === 'AbortError') { say(''); return; }   // fechou a janela de partilha
                say('Não foi possível gerar a imagem. Recarrega a página e tenta outra vez.', true);
            })
            .then(function () { busy(false); });
    }

    buttons.forEach(function (b) { b.addEventListener('click', function () { run(b.getAttribute('data-format'), false); }); });

    // "Partilhar": sempre visível no telemóvel/tablet; no computador só quando o aparelho deixa partilhar ficheiros.
    var isTouch = !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
    if (shareBtn && (canShareFiles || isTouch)) {
        shareBtn.classList.remove('d-none');
        shareBtn.addEventListener('click', function () { run('png', true); });
    }
})();
