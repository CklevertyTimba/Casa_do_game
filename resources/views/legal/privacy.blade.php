@extends('layouts.app')

@section('title', 'Política de Privacidade')

@section('content')
<div class="container py-5 legal-page">
    <div class="row justify-content-center">
        <div class="col-lg-9">

            <div class="card border-0 shadow">
                <div class="card-body p-4 p-lg-5">

                    <div class="text-center mb-5">
                        <h1 class="fw-bold">Política de Privacidade</h1>
                        <p class="text-muted mb-0">
                            Última actualização: {{ now()->format('d/m/Y') }}
                        </p>
                    </div>

                    <div class="alert alert-info border-0">
                        A protecção dos dados dos nossos utilizadores é uma prioridade.
                        Esta Política de Privacidade explica como recolhemos, utilizamos
                        e protegemos as informações fornecidas.
                    </div>

                    <h2>1. Informações Recolhidas</h2>

                    <p>Podemos recolher informações como:</p>

                    <ul>
                        <li>Nome completo;</li>
                        <li>Endereço de correio electrónico;</li>
                        <li>Número de telefone;</li>
                        <li>Dados de autenticação;</li>
                        <li>Informações relacionadas com a utilização da plataforma.</li>
                    </ul>

                    <h2>2. Utilização das Informações</h2>

                    <p>Os dados recolhidos poderão ser utilizados para:</p>

                    <ul>
                        <li>Gerir contas de utilizadores;</li>
                        <li>Autenticar acessos;</li>
                        <li>Melhorar os serviços prestados;</li>
                        <li>Prestar suporte técnico;</li>
                        <li>Enviar notificações e comunicações importantes.</li>
                    </ul>

                    <h2>3. Segurança dos Dados</h2>

                    <p>
                        Adoptamos medidas técnicas e organizacionais adequadas para
                        proteger os dados contra acesso não autorizado, perda,
                        alteração ou divulgação indevida.
                    </p>

                    <h2>4. Partilha de Informações</h2>

                    <p>
                        Não vendemos, alugamos ou comercializamos dados pessoais
                        dos utilizadores.
                    </p>

                    <p>
                        As informações poderão ser partilhadas apenas quando exigido
                        por lei ou por autoridades competentes.
                    </p>

                    <h2>5. Retenção dos Dados</h2>

                    <p>
                        Os dados serão conservados apenas pelo tempo necessário para
                        cumprir as finalidades para as quais foram recolhidos ou para
                        satisfazer obrigações legais.
                    </p>

                    <h2>6. Direitos do Utilizador</h2>

                    <p>O utilizador poderá:</p>

                    <ul>
                        <li>Solicitar acesso aos seus dados;</li>
                        <li>Solicitar correcção de informações incorrectas;</li>
                        <li>Solicitar eliminação dos dados quando aplicável;</li>
                        <li>Solicitar esclarecimentos sobre o tratamento dos dados.</li>
                    </ul>

                    <h2>7. Cookies e Tecnologias Semelhantes</h2>

                    <p>
                        A plataforma poderá utilizar cookies e tecnologias semelhantes
                        para melhorar a experiência do utilizador e optimizar o
                        desempenho do sistema.
                    </p>

                    <h2>8. Alterações desta Política</h2>

                    <p>
                        Esta Política de Privacidade poderá ser actualizada
                        periodicamente para reflectir melhorias ou alterações legais.
                    </p>

                    <h2>9. Contacto</h2>

                    <div class="card border-0 bg-light mt-3">
                        <div class="card-body">

                            @if(config('casa.contact_email'))

                                <p class="mb-3">
                                    <i class="bi bi-envelope-fill text-danger me-2"></i>

                                    <a href="mailto:{{ config('casa.contact_email') }}">
                                        {{ config('casa.contact_email') }}
                                    </a>
                                </p>

                            @endif

                            <p class="mb-3">
                                <i class="bi bi-telephone-fill text-primary me-2"></i>
                                +258 873 418 330
                            </p>

                            <p class="mb-0">
                                <i class="bi bi-whatsapp text-success me-2"></i>

                                <a
                                    href="https://wa.me/258873418330"
                                    target="_blank"
                                >
                                    Falar via WhatsApp
                                </a>
                            </p>

                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>
@endsection