@extends('layouts.app')

@section('title', 'Quase lá')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-6 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-3">
                        <x-brand-mark :size="56" />
                    </div>
                    <h1 class="h4 mb-1 text-center">Quase lá</h1>
                    <p class="text-muted small mb-3 text-center">
                        Vais entrar com a conta Google <strong>{{ $signup['email'] }}</strong>.
                        Só falta dares um nome à tua casa de jogo.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            @foreach ($errors->unique() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('google.store') }}" method="POST" data-once>
                        @csrf

                        @if ($mode === 'code')
                            <div class="mb-3">
                                <label for="invite_code" class="form-label">Código de convite *</label>
                                <input type="text" id="invite_code" name="invite_code" class="form-control"
                                       value="{{ old('invite_code') }}" autocomplete="off" required>
                            </div>
                        @endif

                        <div class="mb-4">
                            <label for="house_name" class="form-label">Nome da casa de jogo *</label>
                            <input type="text" id="house_name" name="house_name" class="form-control"
                                   placeholder="Ex.: Casa do João" value="{{ old('house_name') }}" autofocus required>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Criar casa e entrar</button>
                        </div>
                    </form>

                    <p class="text-center small mt-3 mb-0"><a href="{{ route('login') }}">Cancelar</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
