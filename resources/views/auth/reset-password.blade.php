@extends('layouts.app')

@section('title', 'Palavra-passe nova')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-6 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1 text-center">Escolhe uma palavra-passe nova</h1>
                    <p class="text-muted small mb-3 text-center">Código confirmado. Falta só a palavra-passe nova.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            @foreach ($errors->unique() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('password.update') }}" method="POST" data-once>
                        @csrf

                        <x-password-input name="password" label="Palavra-passe nova" :meter="true" :autofocus="true" />
                        <x-password-input name="password_confirmation" label="Repete a palavra-passe" match="password" />

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Guardar palavra-passe</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
