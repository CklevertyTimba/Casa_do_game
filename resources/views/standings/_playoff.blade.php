@if ($season->playoffs_enabled)
    @php($phase = $season->phase())
    @php($isOwner = auth()->check() && (int) (\App\Support\CurrentHouse::get()?->ownerUserId()) === (int) auth()->id())
    @php($confirmEnd = $pending > 0 ? "Terminar a fase regular? Os {$pending} jogo(s) por jogar serão cancelados e a tabela fecha." : 'Terminar a fase regular e fechar a tabela?')

    @if ($phase !== 'closed')
        <div class="alert {{ in_array($phase, ['regular_ended', 'knockout'], true) ? 'alert-warning' : 'alert-info' }} d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                @if ($phase === 'regular')
                    <strong>Fase regular em curso.</strong>
                    As zonas são provisórias: o 1.º vai directo à final e o 2.º ao 5.º disputam o mata-mata.
                    @if ($season->ends_at) A fase termina a {{ $season->ends_at->format('d/m/Y') }}. @endif
                @elseif ($phase === 'regular_ended')
                    <strong>Fase regular terminada.</strong> Tabela fechada, à espera do sorteio do mata-mata.
                @else
                    <strong>Mata-mata em curso.</strong> Depois da final a temporada encerra sozinha.
                @endif
            </div>

            @admin
                <div class="d-flex gap-2 flex-wrap">
                    @if ($phase === 'regular')
                        <form action="{{ route('seasons.regular.end', $season) }}" method="POST" onsubmit="return confirm(@js($confirmEnd))">
                            @csrf
                            @if ($pending > 0) <input type="hidden" name="cancel_pending" value="1"> @endif
                            <button class="btn btn-sm btn-dark">Terminar fase regular</button>
                        </form>
                    @elseif ($phase === 'regular_ended')
                        <form action="{{ route('seasons.playoffs.draw', $season) }}" method="POST" onsubmit="return confirm('Sortear o mata-mata agora? O sorteio é ao acaso e fica registado.')">
                            @csrf
                            <button class="btn btn-sm btn-success">Sortear mata-mata</button>
                        </form>
                        <form action="{{ route('seasons.regular.reopen', $season) }}" method="POST" onsubmit="return confirm('Reabrir a fase regular? Os qualificados voltam a ser calculados no fim.')">
                            @csrf
                            <button class="btn btn-sm btn-outline-dark">Reabrir fase regular</button>
                        </form>
                    @endif

                    @if ($isOwner && $phase === 'knockout' && $canRedraw)
                        <form action="{{ route('seasons.playoffs.redraw', $season) }}" method="POST" onsubmit="return confirm('Refazer o sorteio? Só é possível antes do primeiro jogo. Fica registado.')">
                            @csrf
                            <button class="btn btn-sm btn-outline-dark">Refazer sorteio</button>
                        </form>
                    @endif

                    @if ($isOwner && $phase !== 'regular')
                        <form action="{{ route('seasons.playoffs.cancel', $season) }}" method="POST" onsubmit="return confirm('Cancelar o mata-mata? Os jogos do mata-mata são apagados e a temporada volta ao modo normal.')">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger">Cancelar mata-mata</button>
                        </form>
                    @endif
                </div>
            @endadmin
        </div>
    @endif

    @if ($bracket)
        @include('standings._bracket')
    @endif
@endif
