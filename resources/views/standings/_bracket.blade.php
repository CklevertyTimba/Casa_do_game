<div class="card shadow-sm mb-3 bk-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Mata-mata</span>
        @if ($bracket['prize'])
            <span class="small text-muted fw-normal">Prémio: {{ $bracket['prize'] }}</span>
        @endif
    </div>
    <div class="card-body">
        @if (! $bracket['drawn'])
            <div class="small text-muted mb-2">Qualificados para os quartos de final, à espera do sorteio:</div>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($bracket['qualified'] as $p)
                    <span class="badge zone-badge zone-badge-ko">{{ $p['position'] }}.º {{ $p['name'] }}</span>
                @endforeach
            </div>
        @else
            <div class="bk-dark js-bracket"
                 data-model="{{ json_encode($bracket, JSON_UNESCAPED_UNICODE) }}"
                 data-trophy="{{ asset('images/trophy.png') }}"></div>
            @if ($bracket['champion'])
                <div class="alert alert-success mt-3 mb-0">
                    <strong>Campeão: {{ $bracket['champion']['name'] }}</strong>
                    @if ($bracket['final_text']) · {{ $bracket['final_text'] }} @endif
                    @if ($bracket['prize']) · {{ $bracket['prize'] }} @endif
                </div>
            @endif
        @endif
    </div>
</div>
<link rel="stylesheet" href="{{ asset('css/bracket.css') }}">
<script src="{{ asset('js/bracket.js') }}"></script>
