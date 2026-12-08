@extends('layouts.app')

@section('title', 'Nova temporada')

@section('content')
    <h1 class="h3 mb-3">Nova temporada</h1>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            <form action="{{ route('seasons.store') }}" method="POST">
                @csrf
                @include('seasons._form', ['submitLabel' => 'Guardar'])
            </form>
        </div>
    </div>
@endsection
