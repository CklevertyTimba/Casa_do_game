@extends('layouts.app')

@section('title', 'Novo jogador')

@section('content')
    <h1 class="h3 mb-3">Novo jogador</h1>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('players.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @include('players._form', ['submitLabel' => 'Guardar'])
            </form>
        </div>
    </div>
@endsection
