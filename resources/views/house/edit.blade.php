@extends('layouts.app')

@section('title', 'Definições da casa')

@section('content')
    <h1 class="h3 mb-3">Definições da casa</h1>

    <div class="card shadow-sm" style="max-width: 600px;">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->unique() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('house.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="name" class="form-label">Nome da casa de jogo *</label>
                    <input type="text" id="name" name="name" class="form-control"
                           value="{{ old('name', $house->name) }}" required>
                </div>

                <div class="mb-4">
                    <label for="address" class="form-label">Endereço da casa (não muda)</label>
                    <input type="text" id="address" class="form-control" readonly
                           value="{{ route('dashboard') }}" onclick="this.select()">
                    
                </div>

                <div class="mb-4">
                    <label for="whatsapp_url" class="form-label">Grupo ou comunidade do WhatsApp (opcional)</label>
                    <input type="url" id="whatsapp_url" name="whatsapp_url" class="form-control"
                           placeholder="https://chat.whatsapp.com/..." value="{{ old('whatsapp_url', $house->whatsapp_url) }}">
                    
                </div>

                <div class="d-grid d-sm-flex gap-2">
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
