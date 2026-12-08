@extends('layouts.app')

@section('title', 'Jogos')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 class="h3 mb-0">Jogos</h1>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if ($seasons->isNotEmpty())
                <form method="GET" action="{{ route('fixtures.index') }}">
                    <select name="season" class="form-select" onchange="this.form.submit()">
                        @foreach ($seasons as $s)
                            <option value="{{ $s->id }}" @selected($season && $season->id === $s->id)>
                                {{ $s->name }}{{ $s->is_active ? ' (principal)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            @admin
                <a href="{{ route('fixtures.create') }}" class="btn btn-primary">+ Novo jogo</a>
            @endadmin
        </div>
    </div>

    @if (! $season)
        <div class="alert alert-warning">
            Ainda não há temporadas.
            @admin
                <a href="{{ route('seasons.create') }}">Cria a primeira</a> para poderes registar jogos.
            @endadmin
        </div>
    @else
        @if ($season->isClosed())
            <div class="alert alert-secondary">
                <x-icon name="lock" fallback="🔒" :size="18" />
                Esta temporada está encerrada.
                @admin
                    Para alterar jogos, reabre-a em <a href="{{ route('seasons.index') }}">Temporadas</a>.
                @endadmin
            </div>
        @endif

        <div class="card shadow-sm">
            <ul class="list-group list-group-flush">
                @forelse ($fixtures as $fixture)
                    <li class="list-group-item py-3">
                        <div class="fixture">
                            <div class="fixture-team home">
                                {{ $fixture->homePlayer->name }}@if ($fixture->homePlayer->trashed()) <small class="text-muted fw-normal">(removido)</small>@endif
                                <x-team-logo :src="$fixture->homePlayer->team_logo_url" :size="24" class="ms-1" />
                            </div>
                            <div class="fixture-score">
                                @if ($fixture->isPlayed())
                                    <span class="badge text-bg-dark fs-6">
                                        {{ $fixture->home_score }} - {{ $fixture->away_score }}@if ($fixture->home_pens !== null) <small>({{ $fixture->home_pens }}–{{ $fixture->away_pens }} pen.)</small>@endif
                                    </span>
                                @else
                                    <span class="text-muted">vs</span>
                                @endif
                            </div>
                            <div class="fixture-team">
                                <x-team-logo :src="$fixture->awayPlayer->team_logo_url" :size="24" class="me-1" />
                                {{ $fixture->awayPlayer->name }}@if ($fixture->awayPlayer->trashed()) <small class="text-muted fw-normal">(removido)</small>@endif
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2">
                            <div class="small text-muted">
                                @if ($fixture->isKnockout())
                                    <span class="badge text-bg-warning">{{ $fixture->stageLabel() }}</span> ·
                                @elseif ($fixture->round)
                                    Jornada {{ $fixture->round }} ·
                                @endif
                                @if ($fixture->isPlayed())
                                    <span class="badge text-bg-success">Realizado</span>
                                @else
                                    <span class="badge text-bg-warning">Agendado</span>
                                @endif
                            </div>

                            @admin
                            <div class="d-flex gap-1">
                                <a href="{{ route('fixtures.edit', $fixture) }}"
                                   class="btn btn-sm {{ $fixture->isPlayed() ? 'btn-outline-secondary' : 'btn-success' }}">
                                    {{ $fixture->isPlayed() ? 'Editar' : 'Lançar resultado' }}
                                </a>

                                <form action="{{ route('fixtures.destroy', $fixture) }}" method="POST"
                                      onsubmit="return confirm('Apagar este jogo?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Apagar</button>
                                </form>
                            </div>
                            @endadmin
                        </div>
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted py-4">
                        Ainda não há jogos nesta temporada.
                    </li>
                @endforelse
            </ul>
        </div>
    @endif
@endsection
