@extends('layouts.app')

@section('title', 'Termos de utilização')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <h1 class="h3 mb-1">Termos de utilização</h1>
            <p class="text-muted small">Última actualização: {{ config('casa.legal_updated') }}</p>

            <h2 class="h5 mt-4">1. O serviço</h2>
            <p>A Casa do Game é uma plataforma para gerir ligas de eFootball entre amigos ("casas de jogo"): jogadores, jogos, classificação, temporadas, mata-mata e ecrã de TV. É operada por {{ config('casa.operator_name') }}.</p>

            <h2 class="h5 mt-4">2. Contas e casas</h2>
            <p>Cada casa tem um dono, que é responsável por tudo o que se regista nela e pelos administradores que convida. Guarda a tua palavra-passe em segurança: és responsável pela actividade da tua conta.</p>

            <h2 class="h5 mt-4">3. Pessoas e conteúdos</h2>
            <p>Ao registares nomes, alcunhas, fotografias e logótipos de jogadores, declaras que essas pessoas (ou os seus responsáveis, se forem menores) sabem e aceitam que apareçam na casa. Não é permitido carregar conteúdos ilegais, ofensivos ou discriminatórios, nem fotografias de terceiros sem autorização.</p>

            <h2 class="h5 mt-4">4. Uso aceitável</h2>
            <p>Não podes tentar aceder a dados de outras casas, sobrecarregar ou atacar o serviço, usar a plataforma para spam, nem automatizar a criação de contas.</p>

            <h2 class="h5 mt-4">5. Disponibilidade</h2>
            <p>O serviço é oferecido "como está". Fazemos cópias de segurança, mas não garantimos funcionamento sem interrupções nem a ausência de erros. Guarda por tua conta os resultados que sejam importantes para ti.</p>

            <h2 class="h5 mt-4">6. Suspensão e remoção</h2>
            <p>Podemos suspender ou remover casas que violem estes termos. O dono pode apagar a sua casa a qualquer momento, e isso apaga todos os dados dela (jogadores, jogos, temporadas, fotografias e logótipos).</p>

            <h2 class="h5 mt-4">7. Alterações</h2>
            <p>Podemos alterar estes termos. Quando a alteração for importante, avisamos no site ou por email. Continuar a usar o serviço depois disso significa que aceitas os novos termos.</p>

            <h2 class="h5 mt-4">8. Contacto</h2>
            <p>
                @if (config('casa.contact_email'))
                    Dúvidas ou pedidos: <a href="mailto:{{ config('casa.contact_email') }}">{{ config('casa.contact_email') }}</a>.
                @else
                    Contacta o administrador da plataforma.
                @endif
            </p>

            <p class="mt-4"><a href="{{ route('legal.privacy') }}">Política de Privacidade</a></p>
        </div>
    </div>
@endsection
