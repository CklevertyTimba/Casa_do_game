@extends('layouts.app')

@section('title', 'Plataforma')

@section('content')
    <div class="mb-3">
        <h1 class="h3 mb-1">Plataforma</h1>
        <p class="text-muted mb-0">Todas as casas de jogo ({{ $houses->count() }}).</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->unique() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Casa</th>
                        <th>Dono</th>
                        <th class="text-center">Jogadores</th>
                        <th class="text-center">Épocas</th>
                        <th>Criada</th>
                        <th>Estado</th>
                        <th class="text-end">Acções</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($houses as $h)
                        <tr>
                            <td data-label="Casa" class="fw-semibold">
                                <a href="{{ route('dashboard', ['house' => $h->slug]) }}" class="text-decoration-none">{{ $h->name }}</a>
                                <div class="small text-muted fw-normal">/c/{{ $h->slug }}</div>
                            </td>
                            <td data-label="Dono">
                                @if ($h->owner)
                                    {{ $h->owner->name }}
                                    <div class="small text-muted">{{ $h->owner->email }}</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td data-label="Jogadores" class="text-center">{{ $h->players_count }}</td>
                            <td data-label="Épocas" class="text-center">{{ $h->seasons_count }}</td>
                            <td data-label="Criada">{{ $h->created_at?->format('d/m/Y') }}</td>
                            <td data-label="Estado">
                                <span>
                                    @if ($h->isSuspended())
                                        <span class="badge text-bg-danger">Suspensa</span>
                                    @else
                                        <span class="badge text-bg-success">Activa</span>
                                    @endif
                                    @if ($h->is_listed)
                                        <span class="badge text-bg-info">Na lista pública</span>
                                    @endif
                                </span>
                            </td>
                            <td class="text-end td-actions">
                                <div class="d-flex gap-1 justify-content-end flex-wrap">
                                    @if ($h->isSuspended())
                                        <form action="{{ route('platform.reactivate', $h) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success">Reactivar</button>
                                        </form>
                                    @else
                                        <form action="{{ route('platform.suspend', $h) }}" method="POST"
                                              onsubmit="return confirm('Suspender {{ addslashes($h->name) }}? Ninguém conseguirá abrir a casa até a reactivares.')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-warning">Suspender</button>
                                        </form>
                                    @endif

                                    <form action="{{ route('platform.destroy', $h) }}" method="POST" class="d-flex gap-1"
                                          onsubmit="return confirm('Apagar {{ addslashes($h->name) }} e TODOS os seus dados? Não dá para desfazer.')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="text" name="confirm_slug" class="form-control form-control-sm"
                                               style="max-width: 170px;" placeholder="escreve: {{ $h->slug }}"
                                               autocomplete="off" required>
                                        <button class="btn btn-sm btn-outline-danger">Apagar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4 td-empty">Ainda não há casas de jogo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
