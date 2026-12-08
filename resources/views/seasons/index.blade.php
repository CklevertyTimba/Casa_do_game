@extends('layouts.app')

@section('title', 'Temporadas')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h1 class="h3 mb-0">Temporadas</h1>
            <small class="text-muted">Podes ter várias temporadas em curso ao mesmo tempo.</small>
        </div>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <x-whatsapp-link />
            @admin
                <a href="{{ route('seasons.create') }}" class="btn btn-primary">+ Nova temporada</a>
            @endadmin
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th>Período</th>
                        <th class="text-center">Jogos</th>
                        <th>Estado</th>
                        <th>Campeão</th>
                        <th class="text-end">Acções</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($seasons as $season)
                        <tr>
                            <td data-label="Nome" class="fw-semibold">
                                <a href="{{ route('seasons.show', $season) }}" class="text-decoration-none text-dark">
                                    {{ $season->name }}
                                </a>
                            </td>
                            <td data-label="Período">
                                @if ($season->starts_at || $season->ends_at)
                                    {{ $season->starts_at?->format('d/m/Y') ?? '?' }}
                                    →
                                    {{ $season->ends_at?->format('d/m/Y') ?? '?' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td data-label="Jogos" class="text-center">{{ $season->fixtures_count }}</td>
                            <td data-label="Estado">
                                <span>
                                    @if ($season->isClosed())
                                        <span class="badge text-bg-dark">Encerrada</span>
                                    @else
                                        <span class="badge text-bg-success">Em curso</span>
                                    @endif
                                    @if ($season->is_active)
                                        <span class="badge text-bg-warning">Principal</span>
                                    @endif
                                    @if ($season->playoffs_enabled)
                                        <span class="badge text-bg-info">Mata-mata</span>
                                    @endif
                                    @if ($season->playoffs_enabled && $season->regular_ended_at && ! $season->isClosed())
                                        <span class="badge text-bg-secondary">Fase regular terminada</span>
                                    @endif
                                </span>
                            </td>
                            <td data-label="Campeão">
                                {{ $season->awards->firstWhere('type', App\Models\Award::CHAMPION)?->player->name ?? '—' }}
                            </td>
                            <td class="text-end td-actions">
                                <div class="d-flex gap-1 justify-content-end flex-wrap">
                                    <a href="{{ route('seasons.show', $season) }}"
                                       class="btn btn-sm btn-outline-primary">Resumo</a>

                                    @unless ($season->isClosed())
                                        <a href="{{ route('tv.ranking', ['season' => $season->id]) }}" target="_blank" rel="noopener"
                                           class="btn btn-sm btn-outline-secondary">TV</a>
                                    @endunless

                                    @admin
                                    @unless ($season->is_active)
                                        <form action="{{ route('seasons.activate', $season) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success">Tornar principal</button>
                                        </form>
                                    @endunless

                                    @if ($season->isClosed())
                                        <form action="{{ route('seasons.reopen', $season) }}" method="POST"
                                              onsubmit="return confirm('Reabrir {{ addslashes($season->name) }}? Os prémios serão removidos.')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-warning">Reabrir</button>
                                        </form>
                                    @else
                                        <form action="{{ route('seasons.close', $season) }}" method="POST"
                                              onsubmit="return confirm('Encerrar {{ addslashes($season->name) }}? Os prémios serão atribuídos e os jogos ficam bloqueados.')">
                                            @csrf
                                            <button class="btn btn-sm btn-dark">Encerrar</button>
                                        </form>
                                    @endif

                                    <a href="{{ route('seasons.edit', $season) }}"
                                       class="btn btn-sm btn-outline-secondary">Editar</a>

                                    <form action="{{ route('seasons.destroy', $season) }}" method="POST"
                                          onsubmit="return confirm('Apagar {{ addslashes($season->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Apagar</button>
                                    </form>
                                    @endadmin
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4 td-empty">
                                Ainda não há temporadas.@admin Cria a primeira!@endadmin
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
