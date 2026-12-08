@extends('layouts.app')

@section('title', 'Início')

@section('content')
    @admin
        <div class="alert alert-info d-flex align-items-center flex-wrap gap-2 py-2">
            <span class="small">Link da tua casa de jogo, para partilhares com os jogadores:</span>
            <input type="text" readonly class="form-control form-control-sm" style="max-width: 460px;"
                   value="{{ route('dashboard') }}" onclick="this.select()">
        </div>
    @endadmin

    @if (! $season)
        <div class="alert alert-warning">
            Ainda não há nenhuma temporada.
            @admin
                <a href="{{ route('seasons.index') }}">Vai às Temporadas</a> para criar a primeira.
            @endadmin
        </div>
    @else
        @php
            $leader  = $stats['leader'];
            $attack  = $stats['best_attack'];
            $defense = $stats['best_defense'];
            $championName = $champion
                ? ($stats['table']->firstWhere('player_id', $champion->player_id)?->display_name ?? $champion->player->name)
                : null;
        @endphp

        @if ($leagues->count() > 1)
            <ul class="nav nav-pills gap-1 mb-3 flex-wrap">
                @foreach ($leagues as $league)
                    <li class="nav-item">
                        <a class="nav-link py-1 {{ $league->id === $season->id ? 'active' : '' }}"
                           href="{{ route('dashboard', ['season' => $league->id]) }}">{{ $league->name }}</a>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <h1 class="h3 mb-0">{{ $season->name }}</h1>
                <small class="text-muted">
                    @if ($season->isClosed())
                        Temporada encerrada
                    @elseif ($season->is_active)
                        Temporada principal · em curso
                    @else
                        Temporada em curso
                    @endif
                </small>
            </div>
            <div class="d-flex gap-2 flex-wrap align-items-center">
                <x-whatsapp-link />
                <a href="{{ route('standings.index') }}" class="btn btn-outline-dark">Ver classificação completa</a>
            </div>
        </div>

        @if ($season->isClosed())
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>
                    <x-icon name="flag" fallback="🏁" :size="20" /> Temporada encerrada.
                    @if ($championName)
                        Campeão: <strong>{{ $championName }}</strong>
                        <x-icon name="trophy" fallback="🏆" :size="20" />
                    @endif
                </span>
                <a href="{{ route('seasons.show', $season) }}" class="btn btn-sm btn-outline-dark">Ver prémios</a>
            </div>
        @endif

        {{-- Números gerais --}}
        <div class="row g-3 mb-3">
            @foreach ([
                ['Jogos realizados', $stats['games_played']],
                ['Jogos por disputar', $stats['games_scheduled']],
                ['Golos marcados', $stats['total_goals']],
                ['Média de golos por jogo', $stats['avg_goals']],
            ] as [$label, $value])
                <div class="col-6 col-md-3">
                    <div class="card shadow-sm text-center h-100">
                        <div class="card-body">
                            <div class="display-6 fw-bold">{{ $value }}</div>
                            <div class="text-muted small">{{ $label }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Destaques --}}
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="card shadow-sm h-100 border-warning">
                    <div class="card-body">
                        <div class="text-muted small mb-1">
                            <x-icon name="trophy" fallback="🏆" :size="18" /> Líder
                        </div>
                        @if ($leader)
                            <div class="d-flex align-items-center gap-2">
                                <x-avatar :src="$leader->display_photo_url" :name="$leader->display_name" :size="44" />
                                <div>
                                    <div class="fs-5 fw-bold">{{ $leader->display_name }}</div>
                                    <div class="small">{{ $leader->points }} pts em {{ $leader->played }} jogos</div>
                                </div>
                            </div>
                        @else
                            <div class="text-muted">—</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">
                            <x-icon name="attack" fallback="⚔️" :size="18" /> Melhor ataque
                        </div>
                        @if ($attack)
                            <div class="d-flex align-items-center gap-2">
                                <x-avatar :src="$attack->display_photo_url" :name="$attack->display_name" :size="44" />
                                <div>
                                    <div class="fs-5 fw-bold">{{ $attack->display_name }}</div>
                                    <div class="small">{{ number_format($attack->goals_for / $attack->played, 2) }} golos por jogo</div>
                                </div>
                            </div>
                        @else
                            <div class="text-muted">—</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">
                            <x-icon name="defense" fallback="🛡️" :size="18" /> Melhor defesa
                        </div>
                        @if ($defense)
                            <div class="d-flex align-items-center gap-2">
                                <x-avatar :src="$defense->display_photo_url" :name="$defense->display_name" :size="44" />
                                <div>
                                    <div class="fs-5 fw-bold">{{ $defense->display_name }}</div>
                                    <div class="small">{{ number_format($defense->goals_against / $defense->played, 2) }} sofridos por jogo</div>
                                </div>
                            </div>
                        @else
                            <div class="text-muted">—</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small mb-1">
                            <x-icon name="bigwin" fallback="💥" :size="18" /> Maior goleada
                        </div>
                        @if ($stats['biggest_win'])
                            <div class="fw-bold">
                                {{ $stats['biggest_win']->homePlayer->name }}
                                {{ $stats['biggest_win']->home_score }} - {{ $stats['biggest_win']->away_score }}
                                {{ $stats['biggest_win']->awayPlayer->name }}
                            </div>
                        @else
                            <div class="text-muted">—</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            {{-- Top 5 --}}
            <div class="col-lg-6">
                <div class="card shadow-sm h-100">
                    <div class="card-header fw-bold">Top 5</div>
                    <table class="table mb-0 align-middle">
                        <tbody>
                            @forelse ($stats['table']->take(5) as $row)
                                <tr>
                                    <td class="fw-bold" style="width: 40px;">{{ $row->position }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <x-team-logo :src="$row->display_team_logo_url" :size="26" />
                                            <span>{{ $row->display_name }}</span>
                                        </div>
                                    </td>
                                    <td class="text-muted small text-end">{{ $row->played }} J</td>
                                    <td class="fw-bold text-end">{{ $row->points }} pts</td>
                                </tr>
                            @empty
                                <tr><td class="text-muted text-center py-3">Ainda não há jogos realizados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Resultados e próximos jogos --}}
            <div class="col-lg-6">
                <div class="card shadow-sm mb-3">
                    <div class="card-header fw-bold">Últimos resultados</div>
                    <ul class="list-group list-group-flush">
                        @forelse ($stats['recent'] as $f)
                            <li class="list-group-item d-flex justify-content-between gap-2">
                                <span>{{ $f->homePlayer->name }}</span>
                                <strong>{{ $f->home_score }} - {{ $f->away_score }}</strong>
                                <span>{{ $f->awayPlayer->name }}</span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted text-center">Sem resultados ainda.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header fw-bold">Próximos jogos</div>
                    <ul class="list-group list-group-flush">
                        @forelse ($stats['upcoming'] as $f)
                            <li class="list-group-item d-flex justify-content-between gap-2">
                                <span>{{ $f->homePlayer->name }}</span>
                                <span class="text-muted">vs</span>
                                <span>{{ $f->awayPlayer->name }}</span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted text-center">Nenhum jogo agendado.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @endif
@endsection
