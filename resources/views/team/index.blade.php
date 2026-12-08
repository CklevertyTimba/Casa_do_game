@extends('layouts.app')

@section('title', 'Equipa')

@section('content')
    <div class="mb-3">
        <h1 class="h3 mb-1">Equipa</h1>
        

    @if (session('invite_link'))
        <div class="alert alert-info">
            <div class="fw-semibold mb-1">Link do convite</div>
            <div class="small mb-2">
                Copia este link e envia-o à pessoa, por exemplo por WhatsApp.
                Por segurança só aparece agora e vale 7 dias.
            </div>
            <input type="text" readonly class="form-control form-control-sm"
                   value="{{ session('invite_link') }}" onclick="this.select()">
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->unique() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Convidar um administrador</h2>
            
            <form action="{{ route('team.invite') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-12 col-md">
                    <input type="email" name="email" class="form-control" placeholder="email@exemplo.com"
                           value="{{ old('email') }}" required>
                </div>
                <div class="col-12 col-md-auto d-grid">
                    <button type="submit" class="btn btn-primary">Criar convite</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header fw-bold">Administradores</div>
        <div class="table-responsive">
            <table class="table table-stack align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Função</th>
                        <th class="text-end">Acções</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $m)
                        <tr>
                            <td data-label="Nome" class="fw-semibold">{{ $m->name }}</td>
                            <td data-label="Email">{{ $m->email }}</td>
                            <td data-label="Função">
                                @if ((int) $m->id === (int) $ownerId)
                                    <span class="badge text-bg-dark">Dono</span>
                                @else
                                    <span class="badge text-bg-secondary">Administrador</span>
                                @endif
                            </td>
                            <td class="text-end td-actions">
                                @if ((int) $m->id !== (int) $ownerId)
                                    <form action="{{ route('team.members.destroy', $m->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Remover {{ addslashes($m->name) }}? A conta dele(a) será apagada.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Remover</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header fw-bold">Convites pendentes</div>
        <ul class="list-group list-group-flush">
            @forelse ($pending as $invite)
                <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span>
                        {{ $invite->email }}
                        <small class="text-muted">· válido até {{ $invite->expires_at->format('d/m/Y') }}</small>
                    </span>
                    <form action="{{ route('team.invitations.destroy', $invite->id) }}" method="POST"
                          onsubmit="return confirm('Cancelar este convite?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-secondary">Cancelar</button>
                    </form>
                </li>
            @empty
                <li class="list-group-item text-muted text-center py-3">Não há convites pendentes.</li>
            @endforelse
        </ul>
    </div>
@endsection
