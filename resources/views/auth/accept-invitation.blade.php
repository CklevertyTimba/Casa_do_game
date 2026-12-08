@extends('layouts.app')

@section('title', 'Aceitar convite')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-1">Foste convidado(a)</h1>
                    <p class="text-muted small mb-3">
                        Para ajudares a gerir a casa de jogo <strong>{{ $house->name }}</strong>.
                        Cria a tua conta para aceitares.
                    </p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            @foreach ($errors->unique() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form action="{{ route('invitation.accept', $token) }}" method="POST" data-once>
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" class="form-control" value="{{ $invitation->email }}" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label">O teu nome *</label>
                            <input type="text" id="name" name="name" class="form-control"
                                   value="{{ old('name') }}" autocomplete="name" autofocus required>
                        </div>

                        <x-password-input name="password" label="Palavra-passe *" :meter="true" />

                        <x-password-input name="password_confirmation" label="Repete a palavra-passe *" match="password" />

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Aceitar convite</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
