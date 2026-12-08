@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->unique() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Temporada: escolhe-se ao criar; ao editar só se mostra --}}
@if ($fixture->exists)
    <p class="text-muted mb-3">Temporada: <strong>{{ $fixture->season->name }}</strong></p>
@else
    <div class="mb-3">
        <label for="season_id" class="form-label">Temporada *</label>
        <select id="season_id" name="season_id" class="form-select" required>
            <option value="">— escolhe —</option>
            @foreach ($seasons as $s)
                <option value="{{ $s->id }}" @selected(old('season_id', $fixture->season_id) == $s->id)>
                    {{ $s->name }}{{ $s->is_active ? ' (principal)' : '' }}
                </option>
            @endforeach
        </select>
    </div>
@endif

<div class="row">
    <div class="col-8 col-md-9 mb-3">
        <label for="home_player_id" class="form-label">Jogador da casa *</label>
        <select id="home_player_id" name="home_player_id" class="form-select" required>
            <option value="">— escolhe —</option>
            @foreach ($players as $p)
                <option value="{{ $p->id }}" @selected(old('home_player_id', $fixture->home_player_id) == $p->id)>
                    {{ $p->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-4 col-md-3 mb-3">
        <label for="home_score" class="form-label">Golos</label>
        <input type="number" id="home_score" name="home_score" class="form-control" min="0" max="99"
               value="{{ old('home_score', $fixture->home_score) }}">
    </div>
</div>

<div class="row">
    <div class="col-8 col-md-9 mb-3">
        <label for="away_player_id" class="form-label">Jogador de fora *</label>
        <select id="away_player_id" name="away_player_id" class="form-select" required>
            <option value="">— escolhe —</option>
            @foreach ($players as $p)
                <option value="{{ $p->id }}" @selected(old('away_player_id', $fixture->away_player_id) == $p->id)>
                    {{ $p->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-4 col-md-3 mb-3">
        <label for="away_score" class="form-label">Golos</label>
        <input type="number" id="away_score" name="away_score" class="form-control" min="0" max="99"
               value="{{ old('away_score', $fixture->away_score) }}">
    </div>
</div>

<div class="mb-2" style="max-width: 200px;">
    <label for="round" class="form-label">Jornada</label>
    <input type="number" id="round" name="round" class="form-control" min="1"
           value="{{ old('round', $fixture->round) }}">
</div>



<div class="d-grid d-sm-flex gap-2">
<button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
<a href="{{ route('fixtures.index', ['season' => $fixture->season_id]) }}"
   class="btn btn-outline-secondary">Cancelar</a>
</div>
