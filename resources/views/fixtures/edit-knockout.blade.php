@extends('layouts.app')

@section('title', 'Resultado · ' . $fixture->stageLabel())

@section('content')
    <h1 class="h3 mb-1">{{ $fixture->stageLabel() }}</h1>
    <p class="text-muted">{{ $fixture->season->name }} · mata-mata</p>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->unique() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('fixtures.update', $fixture) }}" method="POST" data-once
                  @if ($fixture->stage === 'final') onsubmit="return confirm('Esta é a final. Ao guardar, a temporada encerra. Continuar?')" @endif>
                @csrf
                @method('PUT')

                <div class="row g-3 align-items-end mb-3">
                    <div class="col-8">
                        <div class="fw-semibold fs-5">{{ $fixture->homePlayer?->name }}</div>
                    </div>
                    <div class="col-4">
                        <label for="home_score" class="form-label small">Golos</label>
                        <input type="number" id="home_score" name="home_score" class="form-control" min="0" max="99"
                               value="{{ old('home_score', $fixture->home_score) }}" required>
                    </div>
                    <div class="col-8">
                        <div class="fw-semibold fs-5">{{ $fixture->awayPlayer?->name }}</div>
                    </div>
                    <div class="col-4">
                        <label for="away_score" class="form-label small">Golos</label>
                        <input type="number" id="away_score" name="away_score" class="form-control" min="0" max="99"
                               value="{{ old('away_score', $fixture->away_score) }}" required>
                    </div>
                </div>

                <div id="pens" class="border rounded p-3 mb-3 d-none">
                    <div class="fw-semibold mb-1">Empate: pénaltis</div>
                    <p class="small text-muted mb-2">No mata-mata tem de haver um vencedor. Regista o resultado dos pénaltis.</p>
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="home_pens" class="form-label small">{{ $fixture->homePlayer?->name }}</label>
                            <input type="number" id="home_pens" name="home_pens" class="form-control" min="0" max="99"
                                   value="{{ old('home_pens', $fixture->home_pens) }}">
                        </div>
                        <div class="col-6">
                            <label for="away_pens" class="form-label small">{{ $fixture->awayPlayer?->name }}</label>
                            <input type="number" id="away_pens" name="away_pens" class="form-control" min="0" max="99"
                                   value="{{ old('away_pens', $fixture->away_pens) }}">
                        </div>
                    </div>
                </div>

                <div class="d-grid d-sm-flex gap-2">
                    <button type="submit" class="btn btn-primary">Guardar resultado</button>
                    <a href="{{ route('standings.index', ['season' => $fixture->season_id]) }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            var home = document.getElementById('home_score'), away = document.getElementById('away_score'), box = document.getElementById('pens');
            function toggle() { box.classList.toggle('d-none', !(home.value !== '' && away.value !== '' && home.value === away.value)); }
            home.addEventListener('input', toggle); away.addEventListener('input', toggle); toggle();
        })();
    </script>
@endsection
