<div class="card shadow-sm mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Mata-mata</span>
        @if ($bracket['prize'])
            <span class="small text-muted fw-normal">Prémio: {{ $bracket['prize'] }}</span>
        @endif
    </div>
    <div class="card-body">
        @if (! $bracket['drawn'])
            <div class="small text-muted mb-2">Qualificados, à espera do sorteio:</div>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($bracket['qualified'] as $p)
                    <span class="badge zone-badge {{ $p['position'] === 1 ? 'zone-badge-final' : 'zone-badge-ko' }}">
                        {{ $p['position'] }}.º {{ $p['name'] }}{{ $p['position'] === 1 ? ' · final directa' : '' }}
                    </span>
                @endforeach
            </div>
        @else
            <div class="bk-grid">
                @foreach ($bracket['rounds'] as $round)
                    <div class="bk-col">
                        <div class="bk-title">{{ $round['title'] }}</div>
                        @foreach ($round['matches'] as $m)
                            <div class="bk-match">
                                <div class="bk-label">{{ $m['label'] }}@if ($m['pens']) · pén. {{ $m['pens'] }}@endif</div>
                                @foreach (['home', 'away'] as $side)
                                    @php($s = $m[$side])
                                    <div class="bk-row {{ $s['win'] === true ? 'bk-win' : ($s['win'] === false ? 'bk-lose' : '') }} {{ $s['tbd'] ? 'bk-tbd' : '' }}">
                                        <span class="bk-name">
                                            @if ($s['seed']) <small class="text-muted">{{ $s['seed'] }}.º</small> @endif
                                            {{ $s['name'] }}
                                        </span>
                                        <span class="bk-score">{{ $s['score'] ?? '–' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
            @if ($bracket['champion'])
                <div class="alert alert-success mt-3 mb-0">
                    <strong>Campeão: {{ $bracket['champion'] }}</strong>
                    @if ($bracket['prize']) · {{ $bracket['prize'] }} @endif
                </div>
            @endif
        @endif
    </div>
</div>
