@forelse ($rows as $r)
                            @php
                                $h   = $r->house;
                                $hue = crc32($h->slug) % 360;
                            @endphp
                            <tr data-online="{{ $r->online ? '1' : '0' }}" data-status="{{ $h->isSuspended() ? 'suspended' : 'active' }}"
                                data-search="{{ mb_strtolower($h->name . ' ' . $h->slug . ' ' . ($h->owner->name ?? '') . ' ' . ($h->owner->email ?? '')) }}">
                                <td data-label="Casa">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="pf-avatar" style="background: hsl({{ $hue }} 75% 93%); color: hsl({{ $hue }} 55% 32%);">
                                            {{ mb_strtoupper(mb_substr($h->name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <div class="fw-semibold">{{ $h->name }}</div>
                                            <div class="small text-muted">/c/{{ $h->slug }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Dono">
                                    @if ($h->owner)
                                        <div>{{ $h->owner->name }}</div>
                                        <div class="small text-muted">{{ $h->owner->email }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td data-label="Jogadores" class="text-center">{{ $r->players }}</td>
                                <td data-label="Temporadas" class="text-center">{{ $r->seasons }}</td>
                                <td data-label="Jogos" class="text-center">{{ $r->played }}</td>
                                <td data-label="Última actividade">{{ $r->last_played?->format('d/m/Y') ?? '—' }}</td>
                                <td data-label="Criada">{{ $h->created_at?->format('d/m/Y') }}</td>
                                <td data-label="Online">
                                    @if ($r->online)
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="pf-dot pf-dot-on"></span>
                                            <span class="pf-on-text">Online</span>
                                            @if ($r->admin_online)
                                                <span class="badge text-bg-success">Admin</span>
                                            @endif
                                            @if ($r->tv_online)
                                                <span class="badge text-bg-info">TV</span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="pf-dot pf-dot-off"></span>
                                            <span class="text-muted">Offline</span>
                                        </div>
                                        <div class="small text-muted">{{ $r->last_seen ? 'visto ' . $r->seen_ago : 'ainda sem actividade' }}</div>
                                    @endif
                                </td>
                                <td data-label="Estado">
                                    @if ($h->isSuspended())
                                        <span class="badge text-bg-danger">Suspensa</span>
                                    @else
                                        <span class="badge text-bg-success">Activa</span>
                                    @endif
                                </td>
                                <td class="text-end td-actions">
                                    <div class="d-flex gap-1 justify-content-end flex-wrap">
                                        <a href="{{ route('dashboard', ['house' => $h->slug]) }}" target="_blank" rel="noopener"
                                           class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                                            Abrir <x-pf-icon name="external" :size="13" />
                                        </a>

                                        @if ($h->isSuspended())
                                            <form action="{{ route('platform.reactivate', $h) }}" method="POST">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-success">Reactivar</button>
                                            </form>
                                        @else
                                            <form action="{{ route('platform.suspend', $h) }}" method="POST"
                                                  onsubmit="return confirm('Suspender {{ addslashes($h->name) }}? Ninguém conseguirá abrir a casa até a reactivares.')">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-warning">Suspender</button>
                                            </form>
                                        @endif

                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                data-action="{{ route('platform.destroy', $h) }}"
                                                data-name="{{ $h->name }}" data-slug="{{ $h->slug }}">
                                            Apagar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center text-muted py-4 td-empty">Ainda não há casas de jogo.</td></tr>
                        @endforelse
