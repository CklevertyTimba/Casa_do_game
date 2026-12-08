@props([
    'name'         => 'password',
    'label'        => 'Palavra-passe',
    'autocomplete' => 'new-password',
    'meter'        => false,
    'match'        => null,
    'min'          => 8,
    'autofocus'    => false,
])
<div class="mb-3" data-pw-field data-pw-min="{{ $min }}"
     @if ($meter) data-pw-meter @endif
     @if ($match) data-pw-match="#{{ $match }}" @endif>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>

    <div class="input-group">
        <input type="password" id="{{ $name }}" name="{{ $name }}"
               class="form-control {{ $errors->has($name) ? 'is-invalid' : '' }}"
               autocomplete="{{ $autocomplete }}" required @if ($autofocus) autofocus @endif>
        <button type="button" class="btn btn-outline-secondary pw-toggle" data-pw-toggle
                aria-label="Mostrar palavra-passe" aria-pressed="false" tabindex="-1">
            <svg class="pw-eye" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>
            </svg>
            <svg class="pw-eye-off d-none" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19C5 19 1 12 1 12a18.5 18.5 0 0 1 5.06-5.94"/>
                <path d="M9.9 4.24A9.1 9.1 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                <line x1="1" y1="1" x2="23" y2="23"/>
            </svg>
        </button>
    </div>

    <div class="pw-caps small d-none mt-1">Caps Lock está activado</div>

    @if ($meter)
        <div class="pw-meter mt-2" aria-live="polite">
            <div class="pw-meter-bar"><span></span></div>
            <div class="pw-meter-label small mt-1"></div>
        </div>
        <ul class="pw-checklist small list-unstyled mt-2 mb-0">
            <li data-rule="length">Pelo menos {{ $min }} caracteres</li>
            <li data-rule="upper">Uma letra maiúscula (A-Z)</li>
            <li data-rule="lower">Uma letra minúscula (a-z)</li>
            <li data-rule="number">Um número (0-9)</li>
            <li data-rule="symbol">Um símbolo (! @ # $ %)</li>
        </ul>
    @endif

    @if ($match)
        <div class="pw-match small mt-1" data-pw-match-msg aria-live="polite"></div>
    @endif
</div>
