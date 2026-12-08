@extends('layouts.app')

@section('title', $name)

@section('content')
    <a href="{{ route('standings.index', $season ? ['season' => $season->id] : []) }}"
       class="text-decoration-none small">← Classificação</a>

    {{-- Cabeçalho do jogador --}}
    <div class="card shadow-sm mt-2 mb-3">
        <div class="card-body d-flex align-items-center gap-3 flex-wrap">
            <x-avatar :src="$photoUrl" :name="$name" :size="72" />

            <div class="flex-grow-1">
                <h1 class="h4 mb-0">
                    {{ $name }}
                    @if ($player->trashed())
                        <span class="badge text-bg-secondary align-middle fs-6">removido</span>
                    @endif
                </h1>
                @if ($nickname)
                    <div class="text-muted">"{{ $nickname }}"</div>
                @endif
                @if ($team || $logoUrl)
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <x-team-logo :src="$logoUrl" :name="$team ?? ''" :size="24" />
                        <span>{{ $team }}</span>
                    </div>
                @endif
            </div>

            @if ($seasons->isNotEmpty())
                <form method="GET" action="{{ route('standings.player', $player) }}">
                    <select name="season" class="form-select" onchange="this.form.submit()" aria-label="Temporada">
                        @foreach ($seasons as $s)
                            <option value="{{ $s->id }}" @selected($season && $season->id === $s->id)>
                                {{ $s->name }}
                            </option>
                        @endforeach
                        <option value="all" @selected(! $season)>Todas as temporadas</option>
                    </select>
                </form>
            @endif
        </div>
    </div>

    {{-- Números --}}
    <div class="row g-2 mb-3 text-center">
        @if ($position)
            <div class="col-4 col-md">
                <div class="card shadow-sm h-100 border-warning">
                    <div class="card-body py-2">
                        <div class="fs-4 fw-bold">{{ $position }}º</div>
                        <div class="text-muted small">Posição</div>
                    </div>
                </div>
            </div>
        @endif
        @foreach ([
            ['J', 'Jogos', $stats['played']],
            ['V', 'Vitórias', $stats['wins']],
            ['E', 'Empates', $stats['draws']],
            ['D', 'Derrotas', $stats['losses']],
            ['GM', 'Golos marcados', $stats['gf']],
            ['GS', 'Golos sofridos', $stats['ga']],
            ['DG', 'Diferença de golos', ($stats['gd'] > 0 ? '+' : '') . $stats['gd']],
            ['Pts', 'Pontos', $stats['points']],
        ] as [$label, $title, $value])
            <div class="col-3 col-md">
                <div class="card shadow-sm h-100">
                    <div class="card-body py-2" title="{{ $title }}">
                        <div class="fs-4 fw-bold">{{ $value }}</div>
                        <div class="text-muted small">{{ $label }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Forma --}}
    @if ($form->isNotEmpty())
        <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
            <span class="text-muted small">Forma:</span>
            @foreach ($form as $r)
                <span class="badge {{ $r === 'V' ? 'text-bg-success' : ($r === 'E' ? 'text-bg-secondary' : 'text-bg-danger') }}">{{ $r }}</span>
            @endforeach
            <span class="text-muted small">(últimos {{ $form->count() }}, do mais antigo para o mais recente)</span>
        </div>
    @endif

    {{-- Histórico de jogos --}}
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">Histórico de jogos</span>
            <span class="text-muted small">{{ $season ? $season->name : 'Todas as temporadas' }}</span>
        </div>
        <ul class="list-group list-group-flush">
            @forelse ($games as $g)
                <li class="list-group-item">
                    <div class="d-flex align-items-center gap-3">
                        <span class="badge fs-6 {{ $g->result === 'V' ? 'text-bg-success' : ($g->result === 'E' ? 'text-bg-secondary' : 'text-bg-danger') }}"
                              style="min-width: 2rem;" title="{{ $g->result === 'V' ? 'Vitória' : ($g->result === 'E' ? 'Empate' : 'Derrota') }}">{{ $g->result }}</span>

                        <div class="flex-grow-1" style="min-width: 0;">
                            <div class="fw-semibold text-truncate">
                                <span class="text-muted fw-normal">vs</span>
                                {{ $g->opponent?->name ?? '—' }}
                                @if ($g->stage !== 'regular')
                                    <span class="badge text-bg-warning">{{ \App\Models\Fixture::stageLabelFor($g->stage) }}</span>
                                @endif
                                @if ($g->opponent?->is_cpu)
                                    <span class="badge text-bg-info">CPU</span>
                                @endif
                                @if ($g->opponent?->trashed())
                                    <small class="text-muted fw-normal">(removido)</small>
                                @endif
                            </div>
                            <div class="small text-muted">
                                {{ $g->fixture->played_at?->format('d/m/Y') }}
                                @if ($g->fixture->round) · Jornada {{ $g->fixture->round }} @endif
                                · {{ $g->is_home ? 'Em casa' : 'Fora' }}
                                @unless ($season) · {{ $g->fixture->season->name }} @endunless
                            </div>
                        </div>

                        <div class="fs-5 fw-bold text-nowrap">{{ $g->for }} - {{ $g->against }}</div>
                    </div>
                </li>
            @empty
                <li class="list-group-item text-center text-muted py-4">
                    Ainda não jogou nenhum jogo{{ $season ? ' nesta temporada' : '' }}.
                </li>
            @endforelse
        </ul>
    </div>
@endsection
