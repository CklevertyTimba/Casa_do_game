/* Dashboard da plataforma: pesquisa, filtro, janela de apagar e actualização em tempo real. */
(function () {
    'use strict';

    var search = document.getElementById('pfSearch');
    var status = document.getElementById('pfStatus');
    var empty = document.getElementById('pfNoResults');

    // ----- Pesquisa e filtro da tabela (volta a aplicar-se sempre que a tabela é actualizada) -----
    function filter() {
        if (!search || !status) { return; }
        var query = search.value.trim().toLowerCase();
        var wanted = status.value;
        var rows = document.querySelectorAll('#pfRows tr[data-search]');
        var shown = 0;

        rows.forEach(function (row) {
            var matchesText = !query || row.dataset.search.indexOf(query) !== -1;
            var matchesStatus = !wanted
                || (wanted === 'online' ? row.dataset.online === '1' : row.dataset.status === wanted);
            var visible = matchesText && matchesStatus;
            row.classList.toggle('d-none', !visible);
            if (visible) { shown++; }
        });

        if (empty) { empty.classList.toggle('d-none', shown !== 0 || rows.length === 0); }
    }

    if (search) { search.addEventListener('input', filter); }
    if (status) { status.addEventListener('change', filter); }

    // ----- Janela de confirmação para apagar uma casa -----
    var modal = document.getElementById('deleteModal');
    if (modal) {
        var form = document.getElementById('deleteForm');
        var input = document.getElementById('confirmSlug');
        var submit = document.getElementById('deleteSubmit');
        var slug = '';

        modal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            slug = button.dataset.slug;
            form.action = button.dataset.action;
            document.getElementById('deleteName').textContent = button.dataset.name;
            document.getElementById('deleteSlug').textContent = slug;
            input.value = '';
            submit.disabled = true;
        });
        modal.addEventListener('shown.bs.modal', function () { input.focus(); });
        input.addEventListener('input', function () { submit.disabled = input.value.trim() !== slug; });
    }

    // ----- Tempo real: pergunta ao servidor de N em N segundos e troca só o que mudou -----
    var root = document.getElementById('pfLiveRoot');
    if (!root) { return; }

    var url = root.getAttribute('data-live-url');
    var interval = parseInt(root.getAttribute('data-interval'), 10) || 10000;
    var pill = document.getElementById('pfLive');
    var dot = document.getElementById('pfLiveDot');
    var label = document.getElementById('pfLiveText');
    var lastHtml = {};
    var failures = 0;
    var timer = null;

    function setStatus(ok) {
        if (pill) { pill.classList.toggle('is-error', !ok); }
        if (dot) {
            dot.classList.toggle('pf-dot-on', ok);
            dot.classList.toggle('pf-dot-err', !ok);
        }
        if (label) {
            label.textContent = ok
                ? 'Ao vivo · ' + new Date().toLocaleTimeString('pt-PT', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
                : 'Sem ligação · a tentar de novo';
        }
    }

    function apply(data) {
        Object.keys(data.blocks || {}).forEach(function (key) {
            var element = document.querySelector('[data-live="' + key + '"]');
            if (!element || lastHtml[key] === data.blocks[key]) { return; }
            element.innerHTML = data.blocks[key];
            lastHtml[key] = data.blocks[key];
        });

        var count = document.getElementById('pfHouseCount');
        if (count && typeof data.houses_count === 'number') { count.textContent = '(' + data.houses_count + ')'; }

        filter();
    }

    function schedule() {
        clearTimeout(timer);
        var wait = failures ? Math.min(60000, interval * (1 + failures)) : interval;
        timer = setTimeout(poll, wait);
    }

    function poll() {
        // Com o separador escondido não vale a pena gastar pedidos.
        if (document.hidden) { schedule(); return; }

        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
            credentials: 'same-origin'
        })
            .then(function (response) {
                // Sessão terminada: o servidor mandou-nos para o login.
                if (response.redirected || response.status === 401 || response.status === 419) {
                    window.location.reload();
                    throw new Error('sessão terminada');
                }
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.json();
            })
            .then(function (data) {
                apply(data);
                failures = 0;
                setStatus(true);
            })
            .catch(function () {
                failures++;
                setStatus(false);
            })
            .then(schedule);
    }

    // Ao voltar ao separador, actualiza logo.
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { clearTimeout(timer); poll(); }
    });

    schedule();
})();
