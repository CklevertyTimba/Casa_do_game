@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mb-3">
    <label for="name" class="form-label">Nome *</label>
    <input type="text" id="name" name="name" class="form-control"
           placeholder="Ex.: Temporada 2027" value="{{ old('name', $season->name) }}" required>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="starts_at" class="form-label">Data de início</label>
        <input type="date" id="starts_at" name="starts_at" class="form-control"
               value="{{ old('starts_at', $season->starts_at?->format('Y-m-d')) }}">
    </div>
    <div class="col-md-6 mb-3">
        <label for="ends_at" class="form-label">Data de fim</label>
        <input type="date" id="ends_at" name="ends_at" class="form-control"
               value="{{ old('ends_at', $season->ends_at?->format('Y-m-d')) }}">
    </div>
</div>

<div class="card bg-light border-0 mb-4">
    <div class="card-body">
        <div class="form-check mb-2">
            <input type="hidden" name="playoffs_enabled" value="0">
            <input type="checkbox" id="playoffs_enabled" name="playoffs_enabled" value="1" class="form-check-input"
                   {{ old('playoffs_enabled', $season->playoffs_enabled) ? 'checked' : '' }}
                   @disabled($season->regular_ended_at)>
            <label for="playoffs_enabled" class="form-check-label fw-semibold">Mata-mata no fim da temporada</label>
            <div class="form-text">
                Os 8 melhores da tabela disputam quartos de final, semi-finais (2 rodadas) e final, com sorteio.
                Depois da final a temporada encerra sozinha. Desligado, tudo funciona como antes.
            </div>
        </div>
        <label for="prize" class="form-label mt-2 mb-1">Prémio da final (opcional)</label>
        <input type="text" id="prize" name="prize" class="form-control" maxlength="120"
               placeholder="Ex.: Troféu + 2.000 MT" value="{{ old('prize', $season->prize) }}">
    </div>
</div>

<div class="d-grid d-sm-flex gap-2">
<button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
<a href="{{ route('seasons.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>
