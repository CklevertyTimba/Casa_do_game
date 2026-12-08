@extends('layouts.app')

@section('title', 'Jogadores')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h1 class="h3 mb-0">Jogadores</h1>
        @admin
            <a href="{{ route('players.create') }}" class="btn btn-primary">+ Novo jogador</a>
        @endadmin
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Jogador</th>
                        <th>Alcunha</th>
                        <th>Equipa</th>
                        <th class="text-center">Jogos</th>
                        <th>Estado</th>
                        @admin
                            <th class="text-end">Acções</th>
                        @endadmin
                    </tr>
                </thead>
                <tbody>
                    @forelse ($players as $player)
                        <tr>
                            <td data-label="Jogador" class="fw-semibold">
                                <div class="d-flex align-items-center gap-2">
                                    <x-avatar :src="$player->photo_url" :name="$player->name" :size="40" />
                                    <span>{{ $player->name }}</span>
                                    @if ($player->is_cpu)
                                        <span class="badge text-bg-info">CPU</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Alcunha">{{ $player->nickname ?? '—' }}</td>
                            <td data-label="Equipa">
                                <div class="d-flex align-items-center gap-2">
                                    <x-team-logo :src="$player->team_logo_url" :name="$player->favorite_team ?? ''" :size="28" />
                                    <span>{{ $player->favorite_team ?? '—' }}</span>
                                </div>
                            </td>
                            <td data-label="Jogos" class="text-center">{{ $player->home_fixtures_count + $player->away_fixtures_count }}</td>
                            <td data-label="Estado">
                                @if ($player->is_active)
                                    <span class="badge text-bg-success">Activo</span>
                                @else
                                    <span class="badge text-bg-secondary">Inactivo</span>
                                @endif
                            </td>
                            @admin
                            <td class="text-end td-actions">
                                @if ($player->is_cpu)
                                    <span class="text-muted small">Automático</span>
                                @else
                                    <a href="{{ route('players.edit', $player) }}"
                                       class="btn btn-sm btn-outline-secondary">Editar</a>

                                    <form action="{{ route('players.destroy', $player) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Apagar {{ addslashes($player->name) }}? Ele(a) deixa de aparecer na classificação e nos jogos novos. Os jogos que já fez ficam no histórico e os pontos dos outros jogadores não mudam.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Apagar</button>
                                    </form>
                                @endif
                            </td>
                            @endadmin
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4 td-empty">
                                Ainda não há jogadores.@admin Cria o primeiro!@endadmin
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
