@extends('layouts.app')

@section('title', 'Criar conta')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-8 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-3">
                        <x-brand-mark :size="56" />
                    </div>
                    <h1 class="h4 mb-1 text-center">Criar a minha casa de jogo</h1>

                    @if ($mode === 'closed')
                        <div class="alert alert-secondary mt-3 mb-0">
                            Os registos estão fechados de momento. Se queres uma casa de jogo, contacta quem
                            gere a plataforma.
                        </div>
                    @else
                        <p class="text-muted small mb-3">
                            Cada casa de jogo tem os seus próprios jogadores, temporadas e estatísticas, e um
                            endereço próprio para partilhares com quem joga.
                        </p>

                        @if ($errors->any())
                            <div class="alert alert-danger py-2">
                                @foreach ($errors->unique() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <x-google-button label="Registar com Google" />

                        <form action="{{ route('register') }}" method="POST" data-once>
                            @csrf

                            {{-- Campo-armadilha contra robôs: as pessoas não o vêem. --}}
                            <div style="position: absolute; left: -10000px;" aria-hidden="true">
                                <label>Não preencher
                                    <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                                </label>
                            </div>

                            @if ($mode === 'code')
                                <div class="mb-3">
                                    <label for="invite_code" class="form-label">Código de convite *</label>
                                    <input type="text" id="invite_code" name="invite_code" class="form-control"
                                           value="{{ old('invite_code') }}" autocomplete="off" required autofocus>
                                </div>
                            @endif

                            <div class="mb-3">
                                <label for="house_name" class="form-label">Nome da casa de jogo *</label>
                                <input type="text" id="house_name" name="house_name" class="form-control"
                                       placeholder="Ex.: Casa do João" value="{{ old('house_name') }}" required>
                            </div>

                            <hr class="my-4">
                            <p class="small text-muted mb-3">A tua conta de administrador:</p>

                            <div class="mb-3">
                                <label for="name" class="form-label">O teu nome *</label>
                                <input type="text" id="name" name="name" class="form-control"
                                       value="{{ old('name') }}" autocomplete="name" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email * (vamos enviar-te um link para o confirmares)</label>
                                <input type="email" id="email" name="email" class="form-control"
                                       value="{{ old('email') }}" autocomplete="username" required>
                            </div>

                            <x-password-input name="password" label="Palavra-passe *" :meter="true" />

                            <x-password-input name="password_confirmation" label="Repete a palavra-passe *" match="password" />

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Criar conta</button>
                            </div>

                            <p class="small text-muted text-center mt-3 mb-0">
                                Ao criar a conta aceitas os <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Termos</a>
                                e a <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Política de Privacidade</a>.
                            </p>
                        </form>
                    @endif

                    <p class="text-center small text-muted mt-3 mb-0">
                        Já tens conta? <a href="{{ route('login') }}">Entrar</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
