@extends('layouts.app')

@section('title', 'Termos de Uso')

@section('content')
<div class="container py-5 legal-page">
    <div class="row justify-content-center">
        <div class="col-lg-9">

            <div class="card border-0 shadow">
                <div class="card-body p-4 p-lg-5">

                    <div class="text-center mb-5">
                        <h1 class="fw-bold">Termos de Uso</h1>
                        <p class="text-muted mb-0">
                            Última actualização: {{ now()->format('d/m/Y') }}
                        </p>
                    </div>

                    <div class="alert alert-primary border-0">
                        Ao utilizar a plataforma, o utilizador concorda com os presentes
                        Termos de Uso e compromete-se a respeitar as regras estabelecidas.
                    </div>

                    <h2>1. Aceitação dos Termos</h2>

                    <p>
                        Ao criar uma conta ou utilizar os serviços disponibilizados pela
                        plataforma, o utilizador declara ter lido, compreendido e aceite
                        integralmente os presentes Termos de Uso.
                    </p>

                    <h2>2. Utilização da Plataforma</h2>

                    <p>
                        A plataforma foi desenvolvida para apoiar a gestão de casas de jogos,
                        torneios, jogadores, reservas, pagamentos e demais actividades
                        relacionadas com o funcionamento do estabelecimento.
                    </p>

                    <p>
                        O utilizador compromete-se a utilizar o sistema de forma legal,
                        ética e responsável.
                    </p>

                    <h2>3. Responsabilidades do Utilizador</h2>

                    <ul>
                        <li>Fornecer informações verdadeiras e actualizadas;</li>
                        <li>Manter os seus dados de acesso em segurança;</li>
                        <li>Não partilhar credenciais com terceiros;</li>
                        <li>Não utilizar a plataforma para fins ilícitos;</li>
                        <li>Respeitar os direitos dos demais utilizadores;</li>
                        <li>Utilizar o sistema de acordo com estes Termos de Uso.</li>
                    </ul>

                    <h2>4. Pagamentos e Subscrições</h2>

                    <p>
                        Algumas funcionalidades poderão estar sujeitas a subscrição activa
                        ou pagamento periódico.
                    </p>

                    <p>
                        Os pagamentos efectuados destinam-se à utilização dos serviços da
                        plataforma e não são reembolsáveis, salvo quando exigido pela lei.
                    </p>

                    <p>
                        O não pagamento poderá resultar na suspensão temporária ou
                        definitiva do acesso ao serviço.
                    </p>

                    <h2>5. Disponibilidade do Serviço</h2>

                    <p>
                        Empregamos esforços razoáveis para manter a plataforma disponível
                        e funcional. Contudo, poderão ocorrer interrupções temporárias por
                        motivos técnicos, manutenção ou circunstâncias fora do nosso controlo.
                    </p>

                    <h2>6. Suspensão ou Encerramento de Conta</h2>

                    <p>
                        Reservamo-nos o direito de suspender ou encerrar contas que
                        violem estes Termos de Uso, pratiquem actividades fraudulentas
                        ou utilizem a plataforma de forma abusiva.
                    </p>

                    <h2>7. Limitação de Responsabilidade</h2>

                    <p>
                        A plataforma é disponibilizada "tal como está". Não garantimos
                        funcionamento ininterrupto, ausência de erros ou total compatibilidade
                        com todos os dispositivos e sistemas.
                    </p>

                    <p>
                        Em nenhum caso seremos responsáveis por perdas indirectas,
                        interrupções de actividade ou danos resultantes da utilização
                        do sistema.
                    </p>

                    <h2>8. Alterações dos Termos</h2>

                    <p>
                        Estes Termos de Uso poderão ser alterados periodicamente para
                        acomodar melhorias, mudanças legais ou alterações nos serviços.
                    </p>

                    <p>
                        As alterações entram em vigor após a sua publicação na plataforma.
                    </p>

                    <h2>9. Contacto e Suporte</h2>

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
                                    href="https://wa.me/258835468928"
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