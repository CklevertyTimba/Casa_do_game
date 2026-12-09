@extends('layouts.app')

@section('title', 'Definições da casa')

@section('content')
    <h1 class="h3 mb-3">Definições da casa</h1>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->unique() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('house.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label">Nome da casa de jogo *</label>
                    <input type="text" id="name" name="name" class="form-control"
                           value="{{ old('name', $house->name) }}" required>
                </div>

                <div class="mb-4">
                    <label for="address" class="form-label">Endereço da casa (não muda)</label>
                    <input type="text" id="address" class="form-control" readonly
                           value="{{ route('dashboard') }}" onclick="this.select()">
                    <div class="form-text">
                        O endereço mantém-se mesmo que mudes o nome, para os links que já partilhaste continuarem a funcionar.
                    </div>
                </div>

                <div class="mb-4">
                    <label for="whatsapp_url" class="form-label">Grupo ou comunidade do WhatsApp (opcional)</label>
                    <input type="url" id="whatsapp_url" name="whatsapp_url" class="form-control"
                           placeholder="https://chat.whatsapp.com/..." value="{{ old('whatsapp_url', $house->whatsapp_url) }}">
                    <div class="form-text">
                        Cola o link de convite. Aparece um botão do WhatsApp no Início e nas Temporadas para os jogadores
                        entrarem no grupo. Deixa vazio para esconder.
                    </div>
                </div>

                <div class="d-grid d-sm-flex gap-2">
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
    <div class="card shadow-sm mt-4" style="max-width: 600px;" id="exportCard" data-url="{{ route('standings.export') }}">
        <div class="card-body">
            <h2 class="h5 mb-1">Imagem da classificação</h2>
            <p class="text-muted small">
                Gera uma imagem da tabela classificativa para guardares ou partilhares, por exemplo no grupo do WhatsApp.
            </p>

            @if ($seasons->isEmpty())
                <div class="alert alert-info mb-0">Ainda não há temporadas.</div>
            @else
                <label for="exportSeason" class="form-label">Temporada</label>
                <select id="exportSeason" class="form-select mb-3">
                    @foreach ($seasons as $s)
                        <option value="{{ $s->id }}" @selected($currentSeason && $currentSeason->id === $s->id)>
                            {{ $s->name }}{{ $s->closed_at ? ' (encerrada)' : '' }}
                        </option>
                    @endforeach
                </select>

                <div class="d-grid d-sm-flex gap-2">
                    <button type="button" class="btn btn-primary" data-format="png">Descarregar PNG</button>
                    <button type="button" class="btn btn-outline-primary" data-format="jpg">Descarregar JPG</button>
                    <button type="button" class="btn btn-outline-success d-none" id="exportShare">Partilhar…</button>
                </div>

                <div id="exportMsg" class="small mt-3 text-muted" role="status"></div>
                <img id="exportPreview" class="img-fluid rounded border mt-3 d-none" alt="Pré-visualização da classificação">
            @endif
        </div>
    </div>
    <script src="{{ asset('js/standings-image.js') }}"></script>
@endsection
