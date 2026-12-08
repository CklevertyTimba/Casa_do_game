/* Casa do Game · campos de palavra-passe e formulários de autenticação */
(function () {
    'use strict';

    var LABELS = ['', 'Fraca', 'Média', 'Boa', 'Forte', 'Muito forte'];
    var COLORS = ['', '#B91C1C', '#B45309', '#4D7C0F', '#15803D', '#0B7A4B'];
    var WIDTHS = [0, 20, 45, 70, 90, 100];

    /** Avalia uma palavra-passe: que requisitos cumpre e que nível de força tem (0 a 5). */
    function evaluate(value, min) {
        var rules = {
            length: value.length >= min,
            upper: /\p{Lu}/u.test(value),
            lower: /\p{Ll}/u.test(value),
            number: /\p{N}/u.test(value),
            symbol: /[^\p{L}\p{N}\s]/u.test(value)
        };
        var passed = Object.keys(rules).filter(function (key) { return rules[key]; }).length;
        var level;

        if (!value) { level = 0; }
        else if (!rules.length || passed <= 2) { level = 1; }
        else if (passed === 3) { level = 2; }
        else if (passed === 4) { level = 3; }
        else { level = value.length >= 12 ? 5 : 4; }

        return { rules: rules, passed: passed, level: level };
    }

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = { evaluate: evaluate };
    }
    if (typeof document === 'undefined') { return; }

    function initField(field) {
        var input = field.querySelector('input[type="password"], input[type="text"]');
        if (!input) { return; }

        var toggle = field.querySelector('[data-pw-toggle]');
        var caps = field.querySelector('.pw-caps');
        var min = parseInt(field.getAttribute('data-pw-min'), 10) || 8;

        // Mostrar / esconder a palavra-passe
        if (toggle) {
            toggle.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
                toggle.setAttribute('aria-label', show ? 'Esconder palavra-passe' : 'Mostrar palavra-passe');
                toggle.querySelector('.pw-eye').classList.toggle('d-none', show);
                toggle.querySelector('.pw-eye-off').classList.toggle('d-none', !show);
            });
        }

        // Aviso de Caps Lock
        if (caps) {
            var checkCaps = function (event) {
                if (event.getModifierState) {
                    caps.classList.toggle('d-none', !event.getModifierState('CapsLock'));
                }
            };
            input.addEventListener('keydown', checkCaps);
            input.addEventListener('keyup', checkCaps);
            input.addEventListener('blur', function () { caps.classList.add('d-none'); });
        }

        // Medidor de força e lista de requisitos
        if (field.hasAttribute('data-pw-meter')) {
            var bar = field.querySelector('.pw-meter-bar');
            var fill = bar.querySelector('span');
            var label = field.querySelector('.pw-meter-label');
            var items = field.querySelectorAll('[data-rule]');

            var refresh = function () {
                var result = evaluate(input.value, min);

                items.forEach(function (item) {
                    item.classList.toggle('ok', !!result.rules[item.getAttribute('data-rule')]);
                });

                fill.style.width = WIDTHS[result.level] + '%';
                fill.style.backgroundColor = COLORS[result.level] || 'transparent';
                label.textContent = result.level ? 'Força: ' + LABELS[result.level] : '';
                label.style.color = COLORS[result.level] || '';
            };

            input.addEventListener('input', refresh);
            refresh();
        }

        // Confirmação: "coincidem / não coincidem"
        if (field.hasAttribute('data-pw-match')) {
            var target = document.querySelector(field.getAttribute('data-pw-match'));
            var message = field.querySelector('[data-pw-match-msg]');

            if (target && message) {
                var compare = function () {
                    if (!input.value) {
                        message.textContent = '';
                        message.className = 'pw-match small mt-1';
                        return;
                    }
                    var same = input.value === target.value;
                    message.textContent = same ? '✓ As palavras-passe coincidem' : '✕ As palavras-passe não coincidem';
                    message.className = 'pw-match small mt-1 ' + (same ? 'ok' : 'bad');
                };
                input.addEventListener('input', compare);
                target.addEventListener('input', compare);
            }
        }
    }

    // Impede o duplo clique em "Entrar", "Criar conta", etc.
    function initOnce(form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('[type="submit"]');
            if (!button) { return; }
            setTimeout(function () {
                button.dataset.label = button.textContent;
                button.disabled = true;
                button.textContent = 'A processar…';
            }, 0);
        });
        window.addEventListener('pageshow', function () {
            var button = form.querySelector('[type="submit"]');
            if (button && button.dataset.label) {
                button.disabled = false;
                button.textContent = button.dataset.label;
            }
        });
    }

    // Código de 6 números: só aceita dígitos
    function initCode(input) {
        input.addEventListener('input', function () {
            input.value = input.value.replace(/\D+/g, '').slice(0, 6);
        });
    }

    // "Reenviar código" com contagem decrescente
    function initResend(form) {
        var button = form.querySelector('[data-resend-btn]');
        var timer = form.querySelector('[data-resend-timer]');
        var left = parseInt(form.getAttribute('data-cooldown'), 10) || 0;
        if (!button || !timer) { return; }

        var tick = function () {
            if (left > 0) {
                button.disabled = true;
                timer.textContent = '(podes pedir outro em ' + left + ' s)';
                left -= 1;
                setTimeout(tick, 1000);
            } else {
                button.disabled = false;
                timer.textContent = '';
            }
        };
        tick();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-pw-field]').forEach(initField);
        document.querySelectorAll('form[data-once]').forEach(initOnce);
        document.querySelectorAll('input.code-input').forEach(initCode);
        document.querySelectorAll('form[data-resend]').forEach(initResend);
    });
})();
