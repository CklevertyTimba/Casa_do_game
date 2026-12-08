<div class="pf-card h-100">
    <div class="pf-card-head">
        <h2 class="pf-card-title">Online agora</h2>
        <span class="pf-live-count">{{ $kpis['online'] }}</span>
        <span class="small text-muted ms-auto">de {{ $kpis['houses'] }} {{ $kpis['houses'] === 1 ? 'casa' : 'casas' }}</span>
    </div>
    <ul class="list-unstyled pf-feed pf-online-list mb-0">
        @forelse ($online as $o)
            <li class="border-bottom">
                <div style="min-width: 0;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="pf-dot pf-dot-on"></span>
                        <span class="fw-semibold text-truncate">{{ $o->house->name }}</span>
                    </div>
                    <div class="pf-meta">/c/{{ $o->house->slug }}</div>
                </div>
                <div class="d-flex align-items-center gap-1 flex-wrap justify-content-end">
                    @if ($o->admin_online)
                        <span class="badge text-bg-success">Admin</span>
                    @endif
                    @if ($o->tv_online)
                        <span class="badge text-bg-info">TV</span>
                    @endif
                    <span class="pf-meta text-nowrap">{{ $o->seen_ago }}</span>
                </div>
            </li>
        @empty
            <li class="text-muted justify-content-center py-4">Nenhuma casa online neste momento.</li>
        @endforelse
    </ul>
</div>
