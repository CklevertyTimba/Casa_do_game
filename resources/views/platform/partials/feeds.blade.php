<div class="row g-3">
            <div class="col-12 col-lg-7">
                <div class="pf-card h-100">
                    <div class="pf-card-head"><h2 class="pf-card-title">Últimos resultados</h2></div>
                    <ul class="list-unstyled pf-feed mb-0">
                        @forelse ($recentFixtures as $f)
                            <li class="border-bottom">
                                <div class="min-w-0">
                                    <div class="text-truncate">
                                        {{ $f->home }} <span class="pf-score">{{ $f->home_score }} - {{ $f->away_score }}</span> {{ $f->away }}
                                    </div>
                                    <div class="pf-meta">{{ $f->house }}</div>
                                </div>
                                <span class="pf-meta text-nowrap">{{ $f->played_at?->format('d/m/Y') }}</span>
                            </li>
                        @empty
                            <li class="text-muted justify-content-center py-4">Ainda não há resultados.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <div class="pf-card h-100">
                    <div class="pf-card-head"><h2 class="pf-card-title">Casas criadas recentemente</h2></div>
                    <ul class="list-unstyled pf-feed mb-0">
                        @forelse ($recentHouses as $r)
                            <li class="border-bottom">
                                <div class="min-w-0">
                                    <div class="fw-semibold text-truncate">{{ $r->house->name }}</div>
                                    <div class="pf-meta">{{ $r->house->owner->name ?? '—' }}</div>
                                </div>
                                <span class="pf-meta text-nowrap">{{ $r->house->created_at?->format('d/m/Y') }}</span>
                            </li>
                        @empty
                            <li class="text-muted justify-content-center py-4">Ainda não há casas.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
