@extends('layouts.app')

@section('title', 'Política de Privacidade')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <h1 class="h3 mb-1">Política de Privacidade</h1>
            <p class="text-muted small">Última actualização: {{ config('casa.legal_updated') }}</p>

            <h2 class="h5 mt-4">1. Quem trata os dados</h2>
            <p>
                {{ config('casa.operator_name') }}.
                @if (config('casa.contact_email'))
                    Contacto: <a href="mailto:{{ config('casa.contact_email') }}">{{ config('casa.contact_email') }}</a>.
                @endif
            </p>

            <h2 class="h5 mt-4">2. Que dados tratamos</h2>
            <ul>
                <li><strong>Conta:</strong> nome, email e palavra-passe (guardada cifrada, nunca em texto). Se usares "Entrar com Google", recebemos o teu nome e email dessa conta.</li>
                <li><strong>Casa de jogo:</strong> nome, endereço e, se o dono quiser, a ligação ao grupo de WhatsApp.</li>
                <li><strong>Jogadores:</strong> nome, alcunha, equipa, fotografia e logótipo, inseridos pelo dono da casa, além dos jogos, resultados e estatísticas.</li>
                <li><strong>Técnicos:</strong> endereço IP e dados do pedido nos registos do servidor e nos limites de tentativas, para segurança e para evitar abusos.</li>
            </ul>

            <h2 class="h5 mt-4">3. Para que usamos</h2>
            <p>Para gerir a tua conta e a tua casa, mostrar a classificação, os jogos e o ecrã de TV, enviar emails do serviço (confirmação, recuperação de palavra-passe e avisos de segurança) e proteger a plataforma. Não vendemos dados nem mostramos publicidade.</p>

            <h2 class="h5 mt-4">4. Páginas públicas</h2>
            <p>A classificação, os jogos, as temporadas e o ecrã de TV de uma casa são públicos para quem tiver o endereço dessa casa, e mostram o nome, a alcunha, a equipa e a fotografia dos jogadores. O dono deve garantir que os jogadores concordam com isto.</p>

            <h2 class="h5 mt-4">5. Cookies</h2>
            <p>Usamos apenas cookies essenciais: o da sessão (para manteres o login) e o de segurança dos formulários. Não usamos cookies de publicidade nem de análise. O ecrã de TV guarda no teu navegador uma nota simples para não repetir a animação do sorteio.</p>

            <h2 class="h5 mt-4">6. Com quem partilhamos</h2>
            <p>Apenas com os fornecedores que nos permitem funcionar: o alojamento do site, o serviço de envio de emails e, se escolheres "Entrar com Google", a Google. Podemos também divulgar dados quando a lei o exigir.</p>

            <h2 class="h5 mt-4">7. Quanto tempo guardamos</h2>
            <p>Enquanto a casa existir. Quando o dono apaga a casa, os dados e as fotografias dela são apagados. As cópias de segurança são rodadas e as mais antigas (cerca de 14 dias) são eliminadas.</p>

            <h2 class="h5 mt-4">8. Os teus direitos</h2>
            <p>Podes pedir para aceder, corrigir ou apagar os teus dados, e opor-te ao seu tratamento. Se és jogador de uma casa, podes falar com o dono dela ou connosco.</p>

            <h2 class="h5 mt-4">9. Menores</h2>
            <p>Se uma casa tiver jogadores menores de idade, o dono é responsável por ter a autorização dos seus responsáveis.</p>

            <h2 class="h5 mt-4">10. Segurança</h2>
            <p>Usamos ligação cifrada (HTTPS), palavras-passe cifradas, acesso restrito por casa e limites de tentativas. Nenhum sistema é totalmente seguro, mas trabalhamos para proteger os teus dados.</p>

            <p class="mt-4"><a href="{{ route('legal.terms') }}">Termos de utilização</a></p>
        </div>
    </div>
@endsection
