@extends('layouts.app')

@section('title', 'Editar temporada')

@section('content')
    <h1 class="h3 mb-3">Editar temporada</h1>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('seasons.update', $season) }}" method="POST">
                @csrf
                @method('PUT')
                @include('seasons._form', ['submitLabel' => 'Actualizar'])
            </form>
        </div>
    </div>
@endsection
