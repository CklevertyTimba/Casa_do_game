@extends('layouts.app')

@section('title', 'Classificação')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 class="h3 mb-0">Classificação</h1>

        @if ($seasons->isNotEmpty())
            <form method="GET" action="{{ route('standings.index') }}">
                <select name="season" class="form-select" onchange="this.form.submit()">
                    @foreach ($seasons as $s)
                        <option value="{{ $s->id }}" @selected($season && $season->id === $s->id)>
                            {{ $s->name }}{{ $s->is_active ? ' (principal)' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if (! $season)
        <div class="alert alert-warning">
            Ainda não há temporadas.@admin <a href="{{ route('seasons.create') }}">Cria a primeira</a>.@endadmin
        </div>
    @else
        @include('standings._playoff')

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover table-standings align-middle mb-0 text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th class="text-start">Jogador</th>
                            <th title="Jogos">J</th>
                            <th class="d-none d-sm-table-cell" title="Vitórias">V</th>
                            <th class="d-none d-sm-table-cell" title="Empates">E</th>
                            <th class="d-none d-sm-table-cell" title="Derrotas">D</th>
                            <th class="d-none d-md-table-cell" title="Golos marcados">GM</th>
                            <th class="d-none d-md-table-cell" title="Golos sofridos">GS</th>
                            <th title="Diferença de golos">DG</th>
                            <th>Pts</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($table as $row)
                            <tr class="row-link pos-{{ $row->position }} {{ $row->position === 1 ? 'table-warning' : '' }} {{ $season->playoffs_enabled && $row->position === 1 ? 'zone-final' : '' }} {{ $season->playoffs_enabled && $row->position >= 2 && $row->position <= 5 ? 'zone-ko' : '' }}"
                                data-href="{{ route('standings.player', ['player' => $row->player_id, 'season' => $season->id]) }}">
                                <td class="fw-bold">{{ $row->position }}</td>
                                <td class="text-start">
                                    <a href="{{ route('standings.player', ['player' => $row->player_id, 'season' => $season->id]) }}"
                                       class="d-flex align-items-center gap-2 text-reset text-decoration-none">
                                        <x-avatar :src="$row->display_photo_url" :name="$row->display_name" :size="34"
                                                  class="d-none d-sm-inline-flex" />
                                        <x-team-logo :src="$row->display_team_logo_url" :name="$row->display_team ?? ''" :size="26" />
                                        @if ($season->playoffs_enabled && $row->position <= 5)
                                            <span class="badge zone-badge {{ $row->position === 1 ? 'zone-badge-final' : 'zone-badge-ko' }}">{{ $row->position === 1 ? 'Final directa' : 'Mata-mata' }}</span>
                                        @endif
                                        <span class="fw-semibold">{{ $row->display_name }}</span>
                                        @if ($row->display_nickname)
                                            <small class="text-muted d-none d-md-inline">"{{ $row->display_nickname }}"</small>
                                        @endif
                                    </a>
                                </td>
                                <td>{{ $row->played }}</td>
                                <td class="d-none d-sm-table-cell">{{ $row->wins }}</td>
                                <td class="d-none d-sm-table-cell">{{ $row->draws }}</td>
                                <td class="d-none d-sm-table-cell">{{ $row->losses }}</td>
                                <td class="d-none d-md-table-cell">{{ $row->goals_for }}</td>
                                <td class="d-none d-md-table-cell">{{ $row->goals_against }}</td>
                                <td>{{ $row->goal_difference > 0 ? '+' : '' }}{{ $row->goal_difference }}</td>
                                <td class="fw-bold fs-5">{{ $row->points }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-muted py-4">
                                    Ainda não há jogos realizados nesta temporada.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <p class="text-muted small mt-3 mb-0">
            J = jogos, V = vitórias, E = empates, D = derrotas, GM = golos marcados, GS = golos sofridos,
            DG = diferença de golos. Vitória = 3 pts, empate = 1 pt.
            Desempate: diferença de golos, depois golos marcados.
            Só aparecem jogadores com pelo menos um jogo realizado.
            O Computador não aparece na tabela, mas quem joga contra ele soma os pontos normalmente.
            Jogadores apagados saem da tabela e os pontos dos adversários não mudam.
        </p>
    @endif
<script>
        // Clicar em qualquer sítio da linha abre o histórico do jogador.
        document.querySelectorAll('tr.row-link').forEach(function (row) {
            row.addEventListener('click', function (event) {
                if (event.target.closest('a')) { return; }
                window.location.href = row.dataset.href;
            });
        });
    </script>
@endsection
