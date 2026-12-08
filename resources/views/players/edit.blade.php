@extends('layouts.app')

@section('title', 'Editar jogador')

@section('content')
    <h1 class="h3 mb-3">Editar jogador</h1>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('players.update', $player) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('players._form', ['submitLabel' => 'Actualizar'])
            </form>
        </div>
    </div>
@endsection
