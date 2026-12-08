@extends('layouts.app')

@section('title', 'Sem casa de jogo')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4 text-center">
                    <h1 class="h4 mb-2">A tua conta não tem casa de jogo</h1>
                    <p class="text-muted">
                        Esta conta não está associada a nenhuma casa de jogo. Pede um convite ao dono de uma casa
                        ou contacta quem gere a plataforma.
                    </p>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Sair</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
