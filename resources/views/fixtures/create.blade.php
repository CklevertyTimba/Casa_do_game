@extends('layouts.app')

@section('title', 'Novo jogo')

@section('content')
    <h1 class="h3 mb-3">Novo jogo</h1>

    <div class="card shadow-sm" style="max-width: 700px;">
        <div class="card-body">
            <form action="{{ route('fixtures.store') }}" method="POST">
                @csrf
                @include('fixtures._form', ['submitLabel' => 'Guardar'])
            </form>
        </div>
    </div>
@endsection
