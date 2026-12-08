<div class="row g-3">
            <div class="col-12 col-lg-4">
                <div class="pf-card h-100">
                    <div class="pf-card-head"><h2 class="pf-card-title">Novas casas</h2><span class="small text-muted ms-auto">últimos 6 meses</span></div>
                    <div class="pf-card-body">
                        <x-bar-chart :labels="$months" :values="$housesByMonth" color="#0B7A4B" title="Novas casas por mês" />
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="pf-card h-100">
                    <div class="pf-card-head"><h2 class="pf-card-title">Jogos realizados</h2><span class="small text-muted ms-auto">últimos 6 meses</span></div>
                    <div class="pf-card-body">
                        <x-bar-chart :labels="$months" :values="$fixturesByMonth" color="#16335F" title="Jogos realizados por mês" />
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="pf-card h-100">
                    <div class="pf-card-head"><h2 class="pf-card-title">Casas mais activas</h2><span class="small text-muted ms-auto">por jogos realizados</span></div>
                    <div class="pf-card-body">
                        @php $topMax = max(1, (int) ($topHouses->first()->played ?? 1)); @endphp
                        <div class="pf-rank">
                            @forelse ($topHouses as $i => $t)
                                <div class="pf-rank-row">
                                    <span class="pf-rank-n">{{ $i + 1 }}</span>
                                    <div>
                                        <div class="fw-semibold text-truncate">{{ $t->house->name }}</div>
                                        <div class="pf-bar"><span style="width: {{ round($t->played / $topMax * 100) }}%"></span></div>
                                    </div>
                                    <span class="fw-semibold">{{ $t->played }}</span>
                                </div>
                            @empty
                                <div class="text-muted small text-center py-4">Ainda não há jogos realizados.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
