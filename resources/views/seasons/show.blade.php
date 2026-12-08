@extends('layouts.app')

@section('title', $season->name)

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-0">{{ $season->name }}</h1>
            @if ($season->isClosed())
                <small class="text-muted">Encerrada em {{ $season->closed_at->format('d/m/Y') }}</small>
            @else
                <small class="text-muted">Temporada em curso (ainda não encerrada)</small>
            @endif
        </div>
        <a href="{{ route('seasons.index') }}" class="btn btn-outline-secondary">← Voltar às temporadas</a>
    </div>

    {{-- Prémios --}}
    @if ($awards->isNotEmpty())
        <div class="row g-3 mb-4">
            @foreach ($awards as $award)
                @php
                    $row = $byPlayer[$award->player_id] ?? null;
                    [$iconName, $iconFallback] = App\Models\Award::icons()[$award->type] ?? ['trophy', '🏆'];
                    $winnerName = $row?->display_name ?? $award->player->name;
                @endphp
                <div class="col-md-4">
                    <div class="card shadow-sm h-100 {{ $award->type === App\Models\Award::CHAMPION ? 'border-warning border-2' : '' }}">
                        <div class="card-body text-center">
                            <div class="text-muted">
                                <x-icon :name="$iconName" :fallback="$iconFallback" :size="22" />
                                {{ $award->label }}
                            </div>

                            <div class="d-flex justify-content-center my-3">
                                <x-avatar :src="$row?->display_photo_url" :name="$winnerName" :size="84" />
                            </div>

                            <div class="fs-4 fw-bold">{{ $winnerName }}</div>
                            @if ($row?->display_nickname)
                                <div class="text-muted small">"{{ $row->display_nickname }}"</div>
                            @endif

                            @if ($row && ($row->display_team || $row->display_team_logo_url))
                                <div class="d-flex justify-content-center align-items-center gap-2 mt-2">
                                    <x-team-logo :src="$row->display_team_logo_url" :size="26" />
                                    <span class="small">{{ $row->display_team }}</span>
                                </div>
                            @endif

                            <div class="small text-muted mt-2">{{ $award->description }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="alert alert-info">
            Os prémios são atribuídos quando a temporada é encerrada.
        </div>
    @endif

    {{-- Classificação --}}
    <div class="card shadow-sm">
        <div class="card-header fw-bold">
            {{ $season->isClosed() ? 'Classificação final' : 'Classificação actual' }}
        </div>
        <div class="table-responsive">
            <table class="table mb-0 align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th class="text-start">Jogador</th>
                        <th>J</th>
                        <th class="d-none d-sm-table-cell">V</th>
                        <th class="d-none d-sm-table-cell">E</th>
                        <th class="d-none d-sm-table-cell">D</th>
                        <th class="d-none d-md-table-cell">GM</th>
                        <th class="d-none d-md-table-cell">GS</th>
                        <th>DG</th><th>Pts</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($table as $row)
                        <tr class="{{ $row->position === 1 ? 'table-warning' : '' }}">
                            <td class="fw-bold">{{ $row->position }}</td>
                            <td class="text-start">
                                <a href="{{ route('standings.player', ['player' => $row->player_id, 'season' => $season->id]) }}"
                                       class="d-flex align-items-center gap-2 text-reset text-decoration-none">
                                    <x-team-logo :src="$row->display_team_logo_url" :size="24" />
                                    <span class="fw-semibold">{{ $row->display_name }}</span>
                                </a>
                            </td>
                            <td>{{ $row->played }}</td>
                            <td class="d-none d-sm-table-cell">{{ $row->wins }}</td>
                            <td class="d-none d-sm-table-cell">{{ $row->draws }}</td>
                            <td class="d-none d-sm-table-cell">{{ $row->losses }}</td>
                            <td class="d-none d-md-table-cell">{{ $row->goals_for }}</td>
                            <td class="d-none d-md-table-cell">{{ $row->goals_against }}</td>
                            <td>{{ $row->goal_difference > 0 ? '+' : '' }}{{ $row->goal_difference }}</td>
                            <td class="fw-bold">{{ $row->points }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-muted py-3">Sem jogos realizados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
