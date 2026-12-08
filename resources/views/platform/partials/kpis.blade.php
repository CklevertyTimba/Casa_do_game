<div class="row g-3">
            <div class="col-12 col-sm-6">
                <div class="pf-card pf-kpi">
                    <span class="pf-kpi-icon pf-ico-indigo"><x-pf-icon name="home" :size="22" /></span>
                    <div>
                        <div class="pf-kpi-label">Casas de jogo</div>
                        <div class="pf-kpi-value">{{ $kpis['houses'] }}</div>
                        <div class="pf-kpi-note">
                            {{ $kpis['houses'] - $kpis['houses_suspended'] }} activas
                            @if ($kpis['houses_suspended'] > 0) · {{ $kpis['houses_suspended'] }} suspensas @endif
                            · +{{ $kpis['houses_new'] }} em 30 dias
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6">
                <div class="pf-card pf-kpi">
                    <span class="pf-kpi-icon pf-ico-cyan"><x-pf-icon name="users" :size="22" /></span>
                    <div>
                        <div class="pf-kpi-label">Jogadores</div>
                        <div class="pf-kpi-value">{{ $kpis['players'] }}</div>
                        <div class="pf-kpi-note">+{{ $kpis['players_new'] }} em 30 dias</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6">
                <div class="pf-card pf-kpi">
                    <span class="pf-kpi-icon pf-ico-green"><x-pf-icon name="ball" :size="22" /></span>
                    <div>
                        <div class="pf-kpi-label">Jogos realizados</div>
                        <div class="pf-kpi-value">{{ $kpis['fixtures_played'] }}</div>
                        <div class="pf-kpi-note">+{{ $kpis['fixtures_30d'] }} em 30 dias · {{ $kpis['fixtures_pending'] }} agendados</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6">
                <div class="pf-card pf-kpi">
                    <span class="pf-kpi-icon pf-ico-amber"><x-pf-icon name="shield" :size="22" /></span>
                    <div>
                        <div class="pf-kpi-label">Administradores</div>
                        <div class="pf-kpi-value">{{ $kpis['admins'] }}</div>
                        <div class="pf-kpi-note">{{ $kpis['unverified'] }} com email por confirmar</div>
                    </div>
                </div>
            </div>
        </div>
