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

            @if ($fixture->stage === 'semi')
                <div class="alert alert-info small">
                    Semi-final em 2 rodadas: cada rodada dá pontos (vitória 3, empate 1 para cada).
                    Soma-se as duas rodadas; se ficarem iguais depois da rodada 2, decidem os pénaltis.
                </div>
            @endif

            <form action="{{ route('fixtures.update', $fixture) }}" method="POST" data-once
                  @if ($fixture->stage === 'final') onsubmit="return confirm('Esta é a final. Ao guardar, a temporada encerra. Continuar?')" @endif>
                @csrf
                @method('PUT')

                <div class="row g-3 align-items-end mb-3">
                    <div class="col-8"><div class="fw-semibold fs-5">{{ $fixture->homePlayer?->name }}</div></div>
                    <div class="col-4">
                        <label for="home_score" class="form-label small">Golos</label>
                        <input type="number" id="home_score" name="home_score" class="form-control" min="0" max="99"
                               value="{{ old('home_score', $fixture->home_score) }}" required>
                    </div>
                    <div class="col-8"><div class="fw-semibold fs-5">{{ $fixture->awayPlayer?->name }}</div></div>
                    <div class="col-4">
                        <label for="away_score" class="form-label small">Golos</label>
                        <input type="number" id="away_score" name="away_score" class="form-control" min="0" max="99"
                               value="{{ old('away_score', $fixture->away_score) }}" required>
                    </div>
                </div>

                <div id="pens" class="border rounded p-3 mb-3 d-none"
                     data-mode="{{ $hint['mode'] }}" data-h0="{{ $hint['h0'] }}" data-a0="{{ $hint['a0'] }}">
                    <div class="fw-semibold mb-1">Pénaltis</div>
                    <p class="small text-muted mb-2">
                        @if ($hint['mode'] === 'level')
                            Os pontos das duas rodadas ficam iguais. Regista os pénaltis para haver um vencedor.
                        @else
                            No mata-mata tem de haver um vencedor. Regista o resultado dos pénaltis.
                        @endif
                    </p>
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
            var mode = box.dataset.mode, h0 = +box.dataset.h0, a0 = +box.dataset.a0;
            function pts(h, a) { return h > a ? [3, 0] : (h < a ? [0, 3] : [1, 1]); }
            function toggle() {
                var show = false;
                if (home.value !== '' && away.value !== '' && mode !== 'never') {
                    var h = +home.value, a = +away.value;
                    if (mode === 'draw') { show = h === a; }
                    else { var p = pts(h, a); show = (h0 + p[0]) === (a0 + p[1]); }
                }
                box.classList.toggle('d-none', !show);
            }
            home.addEventListener('input', toggle); away.addEventListener('input', toggle); toggle();
        })();
    </script>
@endsection
