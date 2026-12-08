@extends('layouts.app')

@section('title', 'Editar jogo')

@section('content')
    <h1 class="h3 mb-3">{{ $fixture->isPlayed() ? 'Editar jogo' : 'Lançar resultado' }}</h1>

    <div class="card shadow-sm" style="max-width: 700px;">
        <div class="card-body">
            <form action="{{ route('fixtures.update', $fixture) }}" method="POST">
                @csrf
                @method('PUT')
                @include('fixtures._form', ['submitLabel' => 'Actualizar'])
            </form>
        </div>
    </div>
@endsection
