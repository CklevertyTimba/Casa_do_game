@extends('layouts.app')

@section('title', 'Ícones')

@section('content')
    <div class="mb-3">
        <h1 class="h3 mb-1">Ícones</h1>
        <p class="text-muted mb-0">
            PNG, SVG, WebP ou JPG (até 1 MB).
    
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        @foreach ($slots as $slot)
            <div class="col-12 col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="d-flex align-items-center justify-content-center border rounded bg-white flex-shrink-0"
                                 style="width: 64px; height: 64px;">
                                @if ($slot['url'])
                                    <img src="{{ $slot['url'] }}" alt="" width="48" height="48" class="icon">
                                @else
                                    <span class="fs-1" aria-hidden="true">{{ $slot['fallback'] }}</span>
                                @endif
                            </div>
                            <div>
                                <div class="fw-semibold">{{ $slot['label'] }}</div>
                                <div class="small text-muted">{{ $slot['hint'] }}</div>
                                @if ($slot['url'])
                                    <span class="badge text-bg-success">Personalizado</span>
                                @else
                                    <span class="badge text-bg-secondary">Emoji por defeito</span>
                                @endif
                            </div>
                        </div>

                        <form action="{{ route('icons.update', $slot['name']) }}" method="POST"
                              enctype="multipart/form-data" class="d-grid d-sm-flex gap-2">
                            @csrf
                            <input type="file" name="icon" class="form-control"
                                   accept=".png,.jpg,.jpeg,.webp,.svg" required>
                            <button type="submit" class="btn btn-primary">Carregar</button>
                        </form>

                        @if ($slot['url'])
                            <form action="{{ route('icons.destroy', $slot['name']) }}" method="POST" class="mt-2"
                                  onsubmit="return confirm('Voltar a usar o emoji?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-secondary">Repor emoji</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    
@endsection
