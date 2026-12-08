@extends('layouts.platform')

@section('title', 'Plataforma')
@section('heading', 'Visão geral')
@section('subheading', 'Casas de jogo, jogadores e actividade em toda a plataforma')

@section('content')

    <div id="pfLiveRoot" data-live-url="{{ route('platform.live') }}" data-interval="10000" hidden></div>

    {{-- ===== Visão geral ===== --}}
    <section class="pf-section" id="visao-geral">
        <div class="row g-3 mb-3">
            <div class="col-12 col-lg-4" data-live="online">
                @include('platform.partials.online')
            </div>
            <div class="col-12 col-lg-8" data-live="kpis">
                @include('platform.partials.kpis')
            </div>
        </div>

        <div data-live="charts">
            @include('platform.partials.charts')
        </div>
    </section>

    {{-- ===== Casas de jogo ===== --}}
    <section class="pf-section" id="casas">
        <div class="pf-section-title">Casas de jogo</div>
        <div class="pf-card">
            <div class="pf-card-head">
                <h2 class="pf-card-title">Todas as casas <span class="text-muted fw-normal" id="pfHouseCount">({{ $rows->count() }})</span></h2>
                <div class="ms-auto d-flex gap-2 flex-wrap">
                    <div class="pf-search">
                        <x-pf-icon name="search" :size="16" />
                        <input type="search" id="pfSearch" class="form-control form-control-sm" placeholder="Pesquisar casa, dono ou email">
                    </div>
                    <select id="pfStatus" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Todas</option>
                        <option value="online">Online agora</option>
                        <option value="active">Activas</option>
                        <option value="suspended">Suspensas</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table pf-table table-hover table-stack align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Casa</th>
                            <th>Dono</th>
                            <th class="text-center">Jogadores</th>
                            <th class="text-center">Temporadas</th>
                            <th class="text-center">Jogos</th>
                            <th>Última actividade</th>
                            <th>Criada</th>
                            <th>Online</th>
                            <th>Estado</th>
                            <th class="text-end">Acções</th>
                        </tr>
                    </thead>
                    <tbody id="pfRows" data-live="rows">
                        @include('platform.partials.rows')
                    </tbody>
                </table>
            </div>
            <div id="pfNoResults" class="text-center text-muted py-4 d-none">Nenhuma casa encontrada.</div>
        </div>
    </section>

    {{-- ===== Actividade ===== --}}
    <section class="pf-section" id="actividade">
        <div class="pf-section-title">Actividade recente</div>
        <div data-live="feeds">
            @include('platform.partials.feeds')
        </div>
    </section>

    {{-- ===== Apagar casa (confirmação) ===== --}}
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="deleteForm" action="#">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteModalTitle">Apagar casa de jogo</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body">
                        <p>
                            Vais apagar <strong id="deleteName"></strong> e <strong>todos os seus dados</strong>:
                            jogadores, temporadas, jogos, contas, fotos, logos e ícones. Não dá para desfazer.
                        </p>
                        <label for="confirmSlug" class="form-label small">
                            Para confirmares, escreve <code id="deleteSlug"></code>
                        </label>
                        <input type="text" id="confirmSlug" name="confirm_slug" class="form-control"
                               autocomplete="off" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger" id="deleteSubmit" disabled>Apagar tudo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('js/platform-dashboard.js') }}" defer></script>
@endpush
