{{--
    Reproductor continuo.

    · wire:ignore  → Livewire no vuelve a pintar este bloque: el DOM es del JavaScript.
    · data-status  → idle | loading | playing | paused (lo usa Tailwind para cambiar iconos).
    · --glow-1/2   → colores de la luz ambiental, calculados a partir de la portada.
    · data-video   → true mientras suena por el reproductor oficial de YouTube (su video es visible).
    · <audio>      → solo para las canciones guardadas en el dispositivo; el resto suena en YouTube.
--}}
<div wire:ignore data-player data-status="idle" data-muted="false" class="group/player">
    {{-- Luz ambiental de toda la página (detrás del contenido) --}}
    <div class="ambient pointer-events-none fixed inset-0 -z-10" aria-hidden="true"></div>

    {{-- Modal para ver la portada de la canción en grande --}}
    <div
        data-el="cover-modal"
        data-open="false"
        role="dialog"
        aria-modal="true"
        aria-label="Portada de la canción"
        class="cover-modal"
    >
        <div data-el="cover-backdrop" class="cover-modal-backdrop"></div>

        <div class="cover-modal-card glass">
            <button data-el="cover-close" type="button" aria-label="Cerrar portada" class="cover-modal-close">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18" />
                </svg>
            </button>

            <div class="cover-modal-frame">
                <img data-el="cover-modal-img" alt="Portada en alta resolución" referrerpolicy="no-referrer" class="cover-modal-img">
            </div>

            <div class="mt-4 min-w-0">
                <h3 data-el="cover-modal-title" class="truncate text-lg font-semibold tracking-tight text-ink">Canción</h3>
                <button
                    data-el="cover-modal-artist"
                    type="button"
                    class="mt-0.5 block max-w-full truncate text-left text-sm font-medium text-ink/70 transition hover:text-ink hover:underline"
                    title="Ver el perfil del artista"
                ></button>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-1.5">
                <button
                    data-el="cover-modal-play"
                    type="button"
                    class="btn-primary inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold transition active:scale-95"
                >
                    <svg viewBox="0 0 24 24" class="size-3.5" fill="currentColor" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.5-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14Z" /></svg>
                    <span>Reproducir</span>
                </button>

                <button
                    data-el="cover-modal-enqueue"
                    type="button"
                    class="btn-secondary inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-xs font-medium transition"
                    title="Añadir a la fila de reproducción"
                >
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3.75 6.75h10.5M3.75 12h10.5m-10.5 5.25h6.75M17.25 12v6m-3-3h6" />
                    </svg>
                    A la fila
                </button>

                <button
                    data-el="cover-modal-offline"
                    type="button"
                    class="btn-secondary inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-xs font-medium transition"
                    title="Guardar en la app para escuchar sin internet"
                >
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                    </svg>
                    <span data-el="cover-modal-offline-label">Offline</span>
                </button>

                <a
                    data-el="cover-modal-download"
                    href="#"
                    download
                    class="btn-secondary inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-xs font-medium transition"
                    title="Descargar archivo de audio en mi dispositivo"
                >
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Descargar</span>
                </a>
            </div>
        </div>
    </div>

    {{--
        Dónde va el reproductor (data-layout, lo recuerda player-skin.js):
        docked = abajo de lado a lado · floating = donde lo dejaste · mini = círculo.
    --}}
    <div data-el="dock" data-layout="docked" class="app-player-dock pointer-events-none fixed z-40">
        <div class="player-dock-pad">
            <div data-el="frame" class="player-frame relative">
                {{-- Resplandor detrás del reproductor --}}
                <div class="player-glow" aria-hidden="true"></div>

                {{-- Panel desplegable: fila de reproducción --}}
                <aside data-el="queue-panel" data-open="false" aria-label="Fila de reproducción" class="queue-panel glass">
                    <div class="queue-panel-header">
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold tracking-tight text-ink">Fila de reproducción</h3>
                            <p data-el="queue-subtitle" class="text-xs text-ink/60">La fila está vacía</p>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <button data-el="queue-clear" type="button" class="btn-secondary btn-danger rounded-full px-3 py-1 text-xs font-medium transition">
                                Vaciar
                            </button>
                            <button data-el="queue-close" type="button" aria-label="Cerrar fila de reproducción" class="action-btn grid size-8 place-items-center rounded-full transition">
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                    <path d="M6 6l12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <ul data-el="queue-list" class="queue-panel-list"></ul>
                </aside>

                {{-- Panel desplegable: velocidad de reproducción --}}
                <div data-el="speed-panel" data-open="false" role="radiogroup" aria-label="Velocidad de reproducción" class="speed-panel glass">
                    <p class="menu-label">Velocidad</p>

                    @foreach (['0.5' => '0.5×', '0.75' => '0.75×', '1' => 'Normal', '1.25' => '1.25×', '1.5' => '1.5×', '2' => '2×'] as $rate => $label)
                        <button type="button" role="radio" aria-checked="{{ (string) $rate === '1' ? 'true' : 'false' }}" data-speed="{{ $rate }}" class="speed-option">
                            <span>{{ $label }}</span>
                            @if ((string) $rate === '0.5')
                                <span class="text-[11px] opacity-70">Mitad</span>
                            @elseif ((string) $rate === '2')
                                <span class="text-[11px] opacity-70">Doble</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <p
                    data-el="toast"
                    data-show="false"
                    role="status"
                    aria-live="polite"
                    class="playlist-dropdown pointer-events-none absolute -top-3 left-1/2 max-w-[92%] -translate-x-1/2 -translate-y-full truncate rounded-full px-4 py-2 text-xs font-medium text-ink opacity-0 transition duration-300 data-[show=true]:opacity-100"
                ></p>

                <section data-el="panel" class="player-panel glass pointer-events-auto relative rounded-3xl px-3 pt-2.5 pb-3 sm:px-5" aria-label="Reproductor">
                    {{-- Asa para mover el reproductor; doble clic lo vuelve a anclar abajo. --}}
                    <button data-el="grip" type="button" class="player-grip" title="Arrastra para mover el reproductor · doble clic para anclarlo abajo" aria-label="Mover el reproductor">
                        <span aria-hidden="true"></span>
                    </button>

                    {{-- Progreso: el relleno puede ser el color del tema, un color o una imagen propia. --}}
                    <div class="flex items-center gap-3 text-[11px] text-ink/60 tabular-nums">
                        <span data-el="current" class="w-9 text-right">0:00</span>
                        <div data-el="seek-wrap" class="seek-wrap min-w-0 flex-1">
                            <span class="seek-track" aria-hidden="true"><span class="seek-fill"></span></span>
                            <input data-el="seek" type="range" min="0" max="1000" step="1" value="0" disabled class="range range-bare w-full" aria-label="Posición de la canción">
                        </div>
                        <span data-el="duration" class="w-9">0:00</span>
                        <div class="player-window-actions">
                            <button data-el="dock-btn" type="button" class="player-window-btn" title="Anclar abajo" aria-label="Anclar el reproductor abajo">
                                <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16M12 4v11m0 0-4-4m4 4 4-4" /></svg>
                            </button>
                            <button data-el="minimize" type="button" class="player-window-btn" title="Minimizar" aria-label="Minimizar el reproductor">
                                <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 12h12" /></svg>
                            </button>
                        </div>
                    </div>

                    <div class="mt-1 grid grid-cols-1 items-center gap-2.5 md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] md:gap-6">
                        {{-- Canción actual --}}
                        <div class="flex min-w-0 items-center gap-3">
                            <button
                                data-el="cover-trigger"
                                type="button"
                                title="Ver portada en grande"
                                aria-label="Ver portada de la canción en grande"
                                class="cover-zoom-btn relative grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-ink/10 transition sm:size-14"
                            >
                                <svg viewBox="0 0 24 24" class="size-5 text-ink/45" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m9 9 10.5-3m0 6.55v3.75a2.25 2.25 0 0 1-1.63 2.16l-1.32.38a1.8 1.8 0 1 1-.99-3.47l2.31-.66a2.25 2.25 0 0 0 1.63-2.16Zm0 0V2.25L9 5.25v10.3m0 0v3.75a2.25 2.25 0 0 1-1.63 2.16l-1.32.38a1.8 1.8 0 0 1-.99-3.47l2.31-.66A2.25 2.25 0 0 0 9 15.55Z" />
                                </svg>
                                <img data-el="cover" alt="" referrerpolicy="no-referrer" class="absolute inset-0 size-full object-cover opacity-0 transition-opacity duration-500">
                                <span class="cover-zoom-badge" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" class="size-3.5 text-white" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" />
                                    </svg>
                                </span>
                            </button>

                            <div class="min-w-0 flex-1 md:flex-none md:shrink">
                                <p data-el="title" class="truncate text-sm font-semibold text-ink">Nada sonando</p>
                                <button
                                    data-el="artist"
                                    type="button"
                                    class="block max-w-full truncate text-left text-xs text-ink/60 transition hover:text-ink hover:underline"
                                    title="Ver el perfil del artista"
                                >Busca una canción para empezar</button>
                            </div>

                            <button
                                data-el="favorite"
                                data-active="false"
                                type="button"
                                aria-label="Favorito"
                                aria-pressed="false"
                                class="action-btn group/fav grid size-9 shrink-0 place-items-center rounded-full transition group-data-[status=idle]/player:hidden data-[active=true]:text-heart"
                            >
                                <svg viewBox="0 0 24 24" class="size-5 fill-none group-data-[active=true]/fav:fill-current" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                                </svg>
                            </button>

                            <button
                                data-el="offline-btn"
                                data-saved="false"
                                type="button"
                                title="Guardar sin internet en la app"
                                aria-label="Guardar sin internet en la app"
                                class="action-btn grid size-9 shrink-0 place-items-center rounded-full transition group-data-[status=idle]/player:hidden data-[saved=true]:text-success"
                            >
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                                </svg>
                            </button>
                        </div>

                        {{-- Controles --}}
                        <div class="flex items-center justify-between gap-1 md:justify-center md:gap-2.5">
                            <button
                                data-speed-toggle
                                data-open="false"
                                data-active="false"
                                type="button"
                                title="Velocidad de reproducción"
                                aria-label="Velocidad de reproducción"
                                aria-haspopup="true"
                                class="queue-toggle-btn md:hidden"
                            >
                                <span data-speed-label>1×</span>
                            </button>

                            <button
                                data-el="shuffle"
                                data-active="false"
                                type="button"
                                title="Aleatorio"
                                aria-label="Reproducción aleatoria"
                                aria-pressed="false"
                                class="queue-toggle-btn px-0!"
                            >
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 7h3.2a4 4 0 0 1 3.3 1.75l5 7.5A4 4 0 0 0 17.8 18H21m0 0-2.5-2.5M21 18l-2.5 2.5M3 17h3.2a4 4 0 0 0 3.3-1.75l.6-.9M21 6h-3.2a4 4 0 0 0-3.3 1.75l-.6.9M21 6l-2.5-2.5M21 6l-2.5 2.5" />
                                </svg>
                            </button>

                            <button data-el="prev" type="button" aria-label="Anterior" title="Anterior" class="crystal size-10 shrink-0">
                                <svg viewBox="0 0 24 24" class="size-5 -scale-x-100" fill="currentColor" aria-hidden="true"><path d="M5 5.6v12.8a1 1 0 0 0 1.55.83L16 13v5a1 1 0 1 0 2 0V6a1 1 0 1 0-2 0v5L6.55 4.77A1 1 0 0 0 5 5.6Z" /></svg>
                            </button>

                            <button data-el="toggle" type="button" aria-label="Reproducir" class="crystal crystal-strong size-14 shrink-0">
                                <svg viewBox="0 0 24 24" class="size-6 translate-x-px group-data-[status=loading]/player:hidden group-data-[status=playing]/player:hidden" fill="currentColor" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.5-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14Z" /></svg>
                                <svg viewBox="0 0 24 24" class="hidden size-6 group-data-[status=playing]/player:block" fill="currentColor" aria-hidden="true"><rect x="6" y="4.5" width="4.2" height="15" rx="1.3" /><rect x="13.8" y="4.5" width="4.2" height="15" rx="1.3" /></svg>
                                <svg viewBox="0 0 24 24" class="hidden size-6 animate-spin group-data-[status=loading]/player:block" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9" /></svg>
                            </button>

                            <button data-el="next" type="button" aria-label="Siguiente" title="Siguiente" class="crystal size-10 shrink-0">
                                <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M5 5.6v12.8a1 1 0 0 0 1.55.83L16 13v5a1 1 0 1 0 2 0V6a1 1 0 1 0-2 0v5L6.55 4.77A1 1 0 0 0 5 5.6Z" /></svg>
                            </button>

                            <button
                                data-el="dj"
                                data-active="false"
                                type="button"
                                title="Modo DJ: mantiene la fila con música parecida a la que suena"
                                aria-label="Modo DJ"
                                aria-pressed="false"
                                class="queue-toggle-btn tracking-wide"
                            >DJ</button>

                            <button
                                data-el="queue-toggle"
                                data-open="false"
                                type="button"
                                title="Fila de reproducción"
                                aria-label="Fila de reproducción"
                                class="queue-toggle-btn md:hidden"
                            >
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                                </svg>
                                <span data-el="queue-count-mobile" class="queue-badge">0</span>
                            </button>
                        </div>

                        {{-- Velocidad, fila y volumen --}}
                        <div class="hidden items-center justify-end gap-2 md:flex">
                            <button
                                data-speed-toggle
                                data-open="false"
                                data-active="false"
                                type="button"
                                title="Velocidad de reproducción"
                                aria-label="Velocidad de reproducción"
                                aria-haspopup="true"
                                class="queue-toggle-btn"
                            >
                                <span data-speed-label>1×</span>
                            </button>

                            <button
                                data-el="queue-toggle-desktop"
                                data-open="false"
                                type="button"
                                title="Fila de reproducción"
                                aria-label="Fila de reproducción"
                                class="queue-toggle-btn"
                            >
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                                </svg>
                                <span>Fila</span>
                                <span data-el="queue-count" class="queue-badge">0</span>
                            </button>

                            <button data-el="mute" type="button" aria-label="Silenciar" class="action-btn grid size-9 shrink-0 place-items-center rounded-full transition">
                                <svg viewBox="0 0 24 24" class="size-5 group-data-[muted=true]/player:hidden" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.11 5.64a9 9 0 0 1 0 12.72M16.46 8.29a5.25 5.25 0 0 1 0 7.42M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.7-.5-1.94-1.35a9 9 0 0 1 0-4.8c.24-.84 1.06-1.35 1.94-1.35h2.24Z" /></svg>
                                <svg viewBox="0 0 24 24" class="hidden size-5 group-data-[muted=true]/player:block" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.25 9.75 19.5 12m0 0 2.25 2.25M19.5 12l2.25-2.25M19.5 12l-2.25 2.25m-10.5-6 4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.7-.5-1.94-1.35a9 9 0 0 1 0-4.8c.24-.84 1.06-1.35 1.94-1.35h2.24Z" /></svg>
                            </button>
                            <input data-el="volume" type="range" min="0" max="100" step="1" value="80" class="range w-20 lg:w-24" aria-label="Volumen">
                        </div>
                    </div>
                </section>

                {{-- Minimizado: círculo con la portada, los botones esenciales y el progreso en su propio color. --}}
                <div data-el="mini" class="player-mini pointer-events-auto" role="group" aria-label="Reproductor minimizado">
                    <div data-el="mini-disc" class="player-mini-disc" title="Arrastra para mover">
                        <img data-el="mini-cover" alt="" referrerpolicy="no-referrer" class="player-mini-cover">
                        <svg viewBox="0 0 100 100" class="player-mini-ring" aria-hidden="true">
                            <circle cx="50" cy="50" r="47" pathLength="100" class="player-mini-ring-track" />
                            <circle data-el="mini-ring" cx="50" cy="50" r="47" pathLength="100" class="player-mini-ring-fill" />
                        </svg>

                        <div class="player-mini-controls">
                            <button type="button" data-mini="prev" class="player-mini-btn" aria-label="Anterior">
                                <svg viewBox="0 0 24 24" class="size-4 -scale-x-100" fill="currentColor" aria-hidden="true"><path d="M5 5.6v12.8a1 1 0 0 0 1.55.83L16 13v5a1 1 0 1 0 2 0V6a1 1 0 1 0-2 0v5L6.55 4.77A1 1 0 0 0 5 5.6Z" /></svg>
                            </button>
                            <button type="button" data-mini="toggle" class="player-mini-btn player-mini-play" aria-label="Reproducir o pausar">
                                <svg viewBox="0 0 24 24" class="size-6 translate-x-px group-data-[status=loading]/player:hidden group-data-[status=playing]/player:hidden" fill="currentColor" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.5-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14Z" /></svg>
                                <svg viewBox="0 0 24 24" class="hidden size-6 group-data-[status=playing]/player:block" fill="currentColor" aria-hidden="true"><rect x="6" y="4.5" width="4.2" height="15" rx="1.3" /><rect x="13.8" y="4.5" width="4.2" height="15" rx="1.3" /></svg>
                                <svg viewBox="0 0 24 24" class="hidden size-6 animate-spin group-data-[status=loading]/player:block" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9" /></svg>
                            </button>
                            <button type="button" data-mini="next" class="player-mini-btn" aria-label="Siguiente">
                                <svg viewBox="0 0 24 24" class="size-4" fill="currentColor" aria-hidden="true"><path d="M5 5.6v12.8a1 1 0 0 0 1.55.83L16 13v5a1 1 0 1 0 2 0V6a1 1 0 1 0-2 0v5L6.55 4.77A1 1 0 0 0 5 5.6Z" /></svg>
                            </button>
                        </div>

                        <span data-el="mini-time" class="player-mini-time">0:00</span>

                        <button data-el="expand" type="button" class="player-mini-expand" title="Volver al reproductor completo" aria-label="Abrir el reproductor completo">
                            <svg viewBox="0 0 24 24" class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" /></svg>
                        </button>
                    </div>

                    <div class="player-mini-bar" aria-hidden="true"><span data-el="mini-bar"></span></div>
                </div>
            </div>
        </div>
    </div>

    <audio data-el="audio" preload="auto"></audio>

    {{-- Aquí el JS inyecta el estilo de la fila que está sonando --}}
    <style data-el="highlight"></style>
</div>

@script
<script>
    /*
    |--------------------------------------------------------------------------
    | Reproductor — JavaScript sin dependencias
    |--------------------------------------------------------------------------
    | Livewire ejecuta este bloque una sola vez. Como el layout marca el
    | componente como persistente, el estado sobrevive a la navegación SPA.
    |
    | La música suena en el reproductor oficial de YouTube (IFrame Player API):
    | Onda no extrae ni sirve el audio. Solo las canciones guardadas en el
    | dispositivo suenan en el <audio> local. Los dos se manejan igual: el
    | reproductor de YouTube se envuelve con la misma interfaz que <audio>.
    */

    const MAX_RETRIES = 2;        // veces que se reintenta una canción antes de saltarla
    const MAX_SKIPPED = 5;        // canciones seguidas sin poder sonar antes de detenerse
    const STALL_TIMEOUT = 12000;  // ms atascado en "cargando" antes de reintentar
    const START_TIMEOUT = 8000;   // ms para que YouTube empiece a sonar antes de pedir un toque en el video
    const RATES = [0.5, 0.75, 1, 1.25, 1.5, 2]; // velocidades de reproducción disponibles
    const SKIP_DEBOUNCE = 180;    // ms: de varios saltos más seguidos que esto solo se carga el último
    const DJ_REFILL_AT = 2;       // con menos canciones que estas por delante, el modo DJ pide más
    const ARTIST_URL = @js(route('artist', absolute: false));

    const root = $wire.$el;
    const $ = (name) => root.querySelector(`[data-el="${name}"]`);
    const local = $('audio');     // canciones guardadas en el dispositivo
    let audio = local;            // reproductor activo: `local` o `youtube`

    const ui = Object.fromEntries(
        [
            'seek', 'current', 'duration', 'cover', 'cover-trigger', 'title', 'artist', 'favorite', 'offline-btn',
            'prev', 'toggle', 'next', 'shuffle', 'dj', 'mute', 'volume', 'toast', 'highlight',
            'queue-panel', 'queue-subtitle', 'queue-clear', 'queue-close', 'queue-list',
            'queue-toggle', 'queue-toggle-desktop', 'queue-count', 'queue-count-mobile',
            'cover-modal', 'cover-backdrop', 'cover-close', 'cover-modal-img',
            'cover-modal-title', 'cover-modal-artist', 'cover-modal-enqueue', 'cover-modal-play',
            'cover-modal-offline', 'cover-modal-offline-label', 'cover-modal-download',
            'speed-panel',
            'dock', 'frame', 'panel', 'grip', 'dock-btn', 'minimize', 'seek-wrap',
            'mini', 'mini-disc', 'mini-cover', 'mini-ring', 'mini-time', 'mini-bar', 'expand',
        ].map((name) => [name, $(name)]),
    );
    const speedToggles = [...root.querySelectorAll('[data-speed-toggle]')];
    const speedLabels = [...root.querySelectorAll('[data-speed-label]')];
    const speedOptions = [...root.querySelectorAll('[data-speed]')];

    const state = {
        queue: [],            // canciones [{ video_id, title, artist, thumbnail_url, duration }]
        index: -1,
        token: 0,             // invalida cargas viejas cuando se salta rápido
        lastLoadAt: 0,        // cuándo empezó la última carga (para detectar saltos seguidos)
        wantsToPlay: false,   // intención del usuario (independiente de si ya suena)
        resolving: false,     // preparando la canción (reproductor de YouTube o archivo guardado)
        buffering: false,
        seeking: false,
        position: 0,          // último segundo reproducido: desde ahí se reanuda al reintentar
        resumeAt: 0,
        retries: 0,
        failures: 0,
        volume: 0.8,
        muted: false,
        rate: 1,              // velocidad de reproducción elegida
        shuffle: false,       // modo aleatorio
        bag: [],              // aleatorio: canciones que faltan por sonar en esta vuelta, ya barajadas
        played: [],           // canciones por las que se ha pasado, para que "anterior" vuelva por ellas
        dj: false,            // modo DJ: fila que no se acaba
        refilledFor: null,    // canción con la que el modo DJ ya pidió más música
        refilling: false,
        recordPending: false, // la canción actual aún no se ha anotado en el historial
        glow: null,
        stallTimer: null,
        toastTimer: null,
        modalTrack: null,     // canción cuya portada se muestra en el modal
    };

    const current = () => state.queue[state.index] ?? null;
    const isCurrent = (track) => Boolean(track && current()?.video_id === track.video_id);

    /* ---------- Utilidades ---------- */

    function store(key, value) {
        try {
            if (value === undefined) return localStorage.getItem(`player:${key}`);
            localStorage.setItem(`player:${key}`, value);
        } catch {
            return null; // modo privado o almacenamiento bloqueado
        }
    }

    function formatTime(seconds) {
        if (!Number.isFinite(seconds) || seconds < 0) return '0:00';
        const total = Math.floor(seconds);
        const h = Math.floor(total / 3600);
        const m = Math.floor((total % 3600) / 60);
        const s = String(total % 60).padStart(2, '0');
        return h ? `${h}:${String(m).padStart(2, '0')}:${s}` : `${m}:${s}`;
    }

    // Las portadas de googleusercontent aceptan el tamaño en la propia URL.
    const sized = (url, size) => (url || '').replace(/=w\d+-h\d+/, `=w${size}-h${size}`);

    function highResCover(track) {
        const raw = track?.thumbnail_url || '';
        if (/=w\d+-h\d+/.test(raw)) {
            return sized(raw, 1080);
        }
        if (track?.video_id && /^[\w-]{11}$/.test(track.video_id) && raw.includes('ytimg.com')) {
            return `https://i.ytimg.com/vi/${track.video_id}/maxresdefault.jpg`;
        }
        return raw || (track?.video_id ? `https://i.ytimg.com/vi/${track.video_id}/hqdefault.jpg` : '');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function navigateToArtist(artistName) {
        const clean = (artistName || '').trim();
        if (!clean || clean === 'Busca una canción para empezar') return;

        const targetUrl = `${ARTIST_URL}?name=${encodeURIComponent(clean)}`;
        if (window.Livewire?.navigate) {
            window.Livewire.navigate(targetUrl);
        } else {
            window.location.href = targetUrl;
        }
    }

    const detail = (payload) => (Array.isArray(payload) ? payload[0] : payload) ?? {};
    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    function shuffled(list) {
        const copy = [...list];
        for (let i = copy.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [copy[i], copy[j]] = [copy[j], copy[i]];
        }
        return copy;
    }

    /* ---------- Reproductor oficial de YouTube (IFrame Player API) ---------- */

    // Envuelve el reproductor de YouTube con la parte de la interfaz de <audio>
    // que usa este archivo (play, pause, currentTime, duration, eventos…), para
    // que el resto del código no distinga entre una canción guardada y una de YouTube.
    //
    // El iframe vive fuera de <body>: al navegar, Livewire sustituye el body
    // entero y un iframe que se mueve por el DOM se recarga (la canción volvería
    // a empezar). La ventana flotante conserva su posición y tamaño al navegar.
    const youtube = (() => {
        const events = new EventTarget();
        const emit = (type) => events.dispatchEvent(new Event(type));
        const host = document.createElement('div');
        let player = null;   // instancia de YT.Player
        let ready = null;    // promesa: API cargada y reproductor creado
        let ticker = null;   // YouTube no avisa del avance: se consulta cada poco
        let opening = false; // entre pedir un video y su primera respuesta
        let volume = 1;
        let muted = false;
        let rate = 1;
        const sizes = [220, 300, 380, 460];
        let savedWindow = {};
        try { savedWindow = JSON.parse(localStorage.getItem('onda-youtube-window') || '{}'); } catch {}
        let compact = Boolean(savedWindow.compact);
        let width = sizes.includes(savedWindow.width) ? savedWindow.width : 300;
        // Transparencia regulable, sin llegar a ocultarlo: YouTube exige que su reproductor se vea.
        const MIN_OPACITY = 40;
        let opacity = Math.min(100, Math.max(MIN_OPACITY, Number(savedWindow.opacity) || 100));

        host.className = 'video-host';
        host.dataset.show = 'false';
        host.dataset.compact = String(compact);
        const bar = document.createElement('div');
        bar.className = 'video-host-bar';
        bar.innerHTML = `<span class="video-host-label">YouTube</span><div class="video-host-actions"><input type="range" class="video-host-opacity" min="${MIN_OPACITY}" max="100" step="5" value="${opacity}" aria-label="Transparencia del video" title="Transparencia"><button type="button" data-video-action="smaller" aria-label="Hacer video más chico">−</button><button type="button" data-video-action="larger" aria-label="Hacer video más grande">+</button><button type="button" data-video-action="compact" aria-label="Minimizar o restaurar video">▁</button></div>`;
        const frame = document.createElement('div');
        frame.className = 'video-host-frame';
        host.append(bar, frame);
        host.style.setProperty('--video-opacity', opacity / 100);
        bar.querySelector('.video-host-opacity').addEventListener('input', (event) => {
            opacity = Number(event.target.value);
            host.style.setProperty('--video-opacity', opacity / 100);
            saveWindow();
        });
        document.documentElement.append(host);

        function place() {
            const w = Math.min(compact ? 220 : width, Math.max(200, innerWidth - 16));
            const h = w * 9 / 16 + 34;
            const maxLeft = Math.max(8, innerWidth - w - 8);
            const maxTop = Math.max(8, innerHeight - h - 8);
            const left = Number.isFinite(savedWindow.left) ? Math.min(maxLeft, Math.max(8, savedWindow.left)) : maxLeft;
            const top = Number.isFinite(savedWindow.top) ? Math.min(maxTop, Math.max(8, savedWindow.top)) : 16;
            Object.assign(host.style, { left: `${left}px`, top: `${top}px`, width: `${w}px`, height: `${h}px` });
        }
        function saveWindow() {
            try { localStorage.setItem('onda-youtube-window', JSON.stringify({ left: parseFloat(host.style.left), top: parseFloat(host.style.top), width, compact, opacity })); } catch {}
            savedWindow = { left: parseFloat(host.style.left), top: parseFloat(host.style.top), width, compact, opacity };
        }
        place();
        host.addEventListener('click', (event) => {
            const action = event.target.closest('[data-video-action]')?.dataset.videoAction;
            if (!action) return;
            if (action === 'compact') compact = !compact;
            if (action === 'smaller') { compact = false; width = sizes[Math.max(0, sizes.indexOf(width) - 1)]; }
            if (action === 'larger') { compact = false; width = sizes[Math.min(sizes.length - 1, sizes.indexOf(width) + 1)]; }
            host.dataset.compact = String(compact);
            place(); saveWindow();
        });
        let drag = null;
        bar.addEventListener('pointerdown', (event) => {
            if (event.target.closest('button, input')) return;
            const rect = host.getBoundingClientRect();
            drag = { x: event.clientX - rect.left, y: event.clientY - rect.top };
            bar.setPointerCapture(event.pointerId);
        });
        bar.addEventListener('pointermove', (event) => {
            if (!drag) return;
            Object.assign(host.style, { left: `${Math.max(0, Math.min(innerWidth - host.offsetWidth, event.clientX - drag.x))}px`, top: `${Math.max(0, Math.min(innerHeight - host.offsetHeight, event.clientY - drag.y))}px` });
        });
        bar.addEventListener('pointerup', () => { if (drag) saveWindow(); drag = null; });

        const call = (method, ...args) => {
            try {
                return player?.[method]?.(...args);
            } catch {
                return undefined; // el reproductor aún no está listo
            }
        };

        function loadApi() {
            if (window.YT?.Player) return Promise.resolve();

            return new Promise((resolve, reject) => {
                const previous = window.onYouTubeIframeAPIReady;
                window.onYouTubeIframeAPIReady = () => {
                    previous?.();
                    resolve();
                };

                const script = document.createElement('script');
                script.src = 'https://www.youtube.com/iframe_api';
                script.async = true;
                script.onerror = () => reject(new Error('youtube-api'));
                document.head.append(script);
                setTimeout(() => reject(new Error('youtube-api')), 15000);
            });
        }

        function prepare() {
            ready ??= loadApi()
                .then(
                    () =>
                        new Promise((resolve) => {
                            const mount = document.createElement('div');
                            frame.replaceChildren(mount);

                            player = new window.YT.Player(mount, {
                                width: '100%',
                                height: '100%',
                                playerVars: { playsinline: 1, rel: 0, origin: window.location.origin },
                                events: {
                                    onReady: () => resolve(),
                                    onStateChange: ({ data }) => onState(data),
                                    onError: ({ data }) => {
                                        deck.error = { code: data };
                                        emit('error');
                                    },
                                },
                            });
                        }),
                )
                .catch((error) => {
                    ready = null; // la próxima canción lo intenta de nuevo
                    throw error;
                });

            return ready;
        }

        function markLoaded() {
            const duration = call('getDuration');
            if (duration > 0) deck.duration = duration;

            if (deck.readyState === 0) {
                deck.readyState = 4;
                emit('loadedmetadata');
            }
        }

        function onState(code) {
            const { PLAYING, PAUSED, ENDED, BUFFERING, CUED } = window.YT.PlayerState;

            clearInterval(ticker);

            if (code === BUFFERING) {
                opening = false;
                emit('waiting');
            } else if (code === PLAYING) {
                opening = false;
                deck.paused = false;
                deck.ended = false;
                deck.error = null;
                markLoaded();
                call('setPlaybackRate', rate);
                emit('canplay');
                emit('playing');
                ticker = setInterval(() => emit('timeupdate'), 250);
            } else if (code === PAUSED) {
                deck.paused = true;
                if (!opening) emit('pause');
            } else if (code === ENDED) {
                deck.paused = true;
                deck.ended = true;
                emit('ended');
            } else if (code === CUED) {
                markLoaded();
                emit('canplay');
            }
        }

        const deck = {
            paused: true,
            ended: false,
            error: null,       // { code } de onError de YouTube
            duration: NaN,
            readyState: 0,     // 0 = nada cargado · 4 = listo, como en <audio>
            addEventListener: (type, handler) => events.addEventListener(type, handler),

            get currentTime() {
                return call('getCurrentTime') ?? 0;
            },
            set currentTime(seconds) {
                call('seekTo', seconds, true);
            },
            get playbackRate() {
                return rate;
            },
            set playbackRate(value) {
                rate = value;
                call('setPlaybackRate', value);
            },
            set volume(level) {
                volume = level;
                call('setVolume', Math.round(level * 100));
            },
            set muted(value) {
                muted = value;
                call(value ? 'mute' : 'unMute');
            },

            play() {
                call('playVideo');
                return Promise.resolve();
            },
            pause() {
                call('pauseVideo');
            },

            prepare,

            // Carga un video (ya con `prepare()` resuelto) y lo deja sonando o en pausa.
            open(videoId, startAt = 0, autoplay = true) {
                opening = true;
                clearInterval(ticker);
                Object.assign(deck, { paused: true, ended: false, error: null, duration: NaN, readyState: 0 });

                call(autoplay ? 'loadVideoById' : 'cueVideoById', { videoId, startSeconds: Math.floor(startAt) || 0 });
                call('setVolume', Math.round(volume * 100));
                call(muted ? 'mute' : 'unMute');
            },

            // ¿YouTube tiene el video cargado pero no lo deja arrancar solo? (política de autoplay)
            blocked() {
                const code = call('getPlayerState');
                return code === -1 || code === 5;
            },

            show() {
                host.dataset.show = 'true';
                deck.place();
            },

            release() {
                clearInterval(ticker);
                call('stopVideo');
                deck.paused = true;
                deck.readyState = 0;
                host.dataset.show = 'false';
            },

            place,
        };

        return deck;
    })();

    function release(deck) {
        if (deck === youtube) return youtube.release();

        deck.pause();
        deck.removeAttribute('src');
        deck.load();
    }

    // Cambia el reproductor activo y apaga el que se deja.
    function useDeck(deck) {
        if (audio !== deck) {
            release(audio);
            audio = deck;
        }

        root.dataset.video = String(deck === youtube);
        if (deck === youtube) youtube.show();
    }

    function loadFavorite(track) {
        $wire
            .isFavorite(track.video_id)
            .then((favorite) => isCurrent(track) && setFavorite(favorite))
            .catch(() => {}); // sin conexión: el corazón se queda apagado
    }

    /* ---------- Almacenamiento Sin Internet (IndexedDB en la app) ---------- */

    const OFFLINE_DB_NAME = 'onda-offline-v1';
    const OFFLINE_STORE = 'tracks';
    const offlineIds = new Set();
    const activeOfflineDownloads = new Set();
    let currentBlobUrl = null;

    function openOfflineDb() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) {
                return reject(new Error('IndexedDB no soportado'));
            }
            const req = indexedDB.open(OFFLINE_DB_NAME, 1);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(OFFLINE_STORE)) {
                    db.createObjectStore(OFFLINE_STORE, { keyPath: 'video_id' });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function getOfflineTrack(videoId) {
        if (!videoId) return null;
        try {
            const db = await openOfflineDb();
            return await new Promise((resolve) => {
                const tx = db.transaction(OFFLINE_STORE, 'readonly');
                const req = tx.objectStore(OFFLINE_STORE).get(videoId);
                req.onsuccess = () => resolve(req.result || null);
                req.onerror = () => resolve(null);
            });
        } catch {
            return null;
        }
    }

    async function syncOfflineBadges() {
        try {
            const db = await openOfflineDb();
            const keys = await new Promise((resolve) => {
                const tx = db.transaction(OFFLINE_STORE, 'readonly');
                const req = tx.objectStore(OFFLINE_STORE).getAllKeys();
                req.onsuccess = () => resolve(req.result || []);
                req.onerror = () => resolve([]);
            });
            offlineIds.clear();
            keys.forEach((k) => offlineIds.add(String(k)));
        } catch {
            // IndexedDB bloqueado o no disponible
        }

        document.querySelectorAll('[data-video-id]').forEach((row) => {
            const id = row.getAttribute('data-video-id');
            const isSaved = offlineIds.has(id);
            row.setAttribute('data-offline', isSaved ? 'true' : 'false');
            const label = row.querySelector('.offline-menu-label');
            if (label) {
                label.textContent = isSaved
                    ? 'Quitar de canciones sin internet'
                    : 'Guardar sin internet (en la app)';
            }
        });

        const cur = current();
        if (ui['offline-btn']) {
            const isCurSaved = Boolean(cur && offlineIds.has(cur.video_id));
            ui['offline-btn'].dataset.saved = String(isCurSaved);
            ui['offline-btn'].title = isCurSaved
                ? 'Guardada sin internet en la app (clic para quitar)'
                : 'Guardar sin internet en la app';
        }

        if (state.modalTrack && ui['cover-modal-offline-label']) {
            const isModalSaved = offlineIds.has(state.modalTrack.video_id);
            ui['cover-modal-offline-label'].textContent = isModalSaved ? 'En la app ✓' : 'Offline';
        }
    }

    // Descarga la portada (pequeña) para guardarla junto al audio. Devuelve null si no se puede.
    async function fetchCoverBlob(url) {
        if (!url) return null;

        try {
            const response = await fetch(sized(url, 300), { mode: 'cors', credentials: 'omit', referrerPolicy: 'no-referrer' });
            if (!response.ok) return null;

            const cover = await response.blob();

            return cover.type.startsWith('image/') && cover.size <= 1024 * 1024 ? cover : null;
        } catch {
            return null;
        }
    }

    // Las canciones guardadas antes de que existiera el modo sin conexión no tienen portada: se les añade ahora.
    async function backfillOfflineCovers() {
        if (!navigator.onLine) return;

        try {
            const db = await openOfflineDb();
            const records = await new Promise((resolve) => {
                const req = db.transaction(OFFLINE_STORE, 'readonly').objectStore(OFFLINE_STORE).getAll();
                req.onsuccess = () => resolve(req.result || []);
                req.onerror = () => resolve([]);
            });

            for (const record of records.filter((item) => !item.cover && item.thumbnail_url).slice(0, 40)) {
                const cover = await fetchCoverBlob(record.thumbnail_url);
                if (!cover) continue;

                await new Promise((resolve) => {
                    const tx = db.transaction(OFFLINE_STORE, 'readwrite');
                    tx.objectStore(OFFLINE_STORE).put({ ...record, cover });
                    tx.oncomplete = () => resolve(true);
                    tx.onerror = () => resolve(false);
                    tx.onabort = () => resolve(false);
                });
            }
        } catch {
            // Sin IndexedDB no hay nada que completar.
        }
    }

    async function removeTrackOffline(videoId, { notify = true } = {}) {
        if (!videoId) return;
        try {
            const db = await openOfflineDb();
            await new Promise((resolve) => {
                const tx = db.transaction(OFFLINE_STORE, 'readwrite');
                tx.objectStore(OFFLINE_STORE).delete(videoId);
                tx.oncomplete = () => resolve(true);
                tx.onerror = () => resolve(false);
            });
        } catch {
            // ignorar
        }

        offlineIds.delete(videoId);
        await syncOfflineBadges();

        try {
            await $wire.markOfflineRemoved(videoId);
            Livewire.dispatch('offline-changed');
        } catch {
            // puede estar sin conexión
        }

        if (notify) {
            toast('Canción eliminada del almacenamiento sin internet');
        }
    }

    async function toggleTrackOffline(track) {
        if (!track?.video_id) return;

        if (offlineIds.has(track.video_id)) {
            return removeTrackOffline(track.video_id);
        }

        if (activeOfflineDownloads.has(track.video_id)) {
            toast('Ya se está guardando «' + track.title + '»…');
            return;
        }

        activeOfflineDownloads.add(track.video_id);

        // Se solicita dentro del clic del usuario para reducir el riesgo de que
        // el navegador elimine las canciones por falta de espacio.
        let persistencePromise = Promise.resolve(false);
        try {
            if (typeof navigator.storage?.persist === 'function') {
                persistencePromise = navigator.storage.persist().catch(() => false);
            }
        } catch {}

        toast('Preparando «' + track.title + '» para escuchar sin internet…');

        try {
            const persistentStorage = await persistencePromise;
            const result = await $wire.resolveStream(track.video_id, false);
            if (!result?.ok || !result.stream?.sources?.length) {
                throw new Error('No se pudo resolver el audio.');
            }

            const source = pickSource(result.stream.sources) || result.stream.sources[0];
            const streamUrl = source.url;
            const mimeType = source.mime_type || 'audio/webm';

            // Descarga por bloques de 2 MB desde el proxy local /stream/{videoId}/0.
            const chunks = [];
            const chunkSize = 2 * 1024 * 1024;
            let start = 0;
            let totalSize = 0;
            let reachedEnd = false;
            const maxBytes = 50 * 1024 * 1024;

            while (start < maxBytes) {
                const end = Math.min(start + chunkSize - 1, maxBytes - 1);
                const requestedBytes = end - start + 1;
                const response = await fetch(streamUrl, {
                    headers: { Range: 'bytes=' + start + '-' + end },
                    credentials: 'same-origin',
                });

                if (response.status === 416 && chunks.length > 0) {
                    reachedEnd = true;
                    break;
                }
                if (!response.ok && response.status !== 206) {
                    throw new Error('HTTP ' + response.status);
                }

                const buffer = await response.arrayBuffer();
                if (buffer.byteLength === 0) {
                    reachedEnd = response.status === 200 || chunks.length > 0;
                    break;
                }
                if (buffer.byteLength > maxBytes - start) {
                    throw new Error('La canción supera el límite de 50 MB.');
                }

                const contentRange = response.headers.get('Content-Range');
                if (response.status === 206) {
                    const match = contentRange?.match(/^bytes (\d+)-(\d+)\/(\d+|\*)$/i);
                    if (!match || Number(match[1]) !== start) {
                        throw new Error('El servidor no confirmó la descarga completa.');
                    }
                    if (match[3] !== '*') totalSize = Number(match[3]);
                }

                chunks.push(buffer);
                start += buffer.byteLength;

                if (response.status === 200 || (totalSize > 0 && start >= totalSize) || buffer.byteLength < requestedBytes) {
                    reachedEnd = true;
                    break;
                }
            }

            if (!chunks.length) {
                throw new Error('El audio llegó vacío.');
            }
            if (!reachedEnd) {
                throw new Error('La descarga superó 50 MB o no se pudo confirmar completa.');
            }

            const blob = new Blob(chunks, { type: mimeType });
            const record = {
                video_id: track.video_id,
                title: track.title || 'Canción',
                artist: track.artist || '',
                thumbnail_url: track.thumbnail_url || '',
                duration: Number(track.duration || 0),
                mime_type: mimeType,
                size_bytes: blob.size,
                blob,
                // La portada va con la canción: el modo sin conexión no puede pedirla a internet.
                cover: await fetchCoverBlob(track.thumbnail_url),
                saved_at: Date.now(),
            };

            const db = await openOfflineDb();
            await new Promise((resolve, reject) => {
                const tx = db.transaction(OFFLINE_STORE, 'readwrite');
                tx.objectStore(OFFLINE_STORE).put(record);
                tx.oncomplete = () => {
                    db.close();
                    resolve(true);
                };
                tx.onerror = () => {
                    db.close();
                    reject(tx.error);
                };
                tx.onabort = () => {
                    db.close();
                    reject(tx.error || new Error('No se pudo guardar en el navegador.'));
                };
            });

            offlineIds.add(track.video_id);
            await syncOfflineBadges();

            try {
                await $wire.markOfflineSaved(
                    {
                        video_id: record.video_id,
                        title: record.title,
                        artist: record.artist,
                        thumbnail_url: record.thumbnail_url,
                        duration: record.duration,
                    },
                    blob.size,
                    mimeType,
                );
                Livewire.dispatch('offline-changed');
            } catch {
                // metadatos opcionales
            }

            const mb = (blob.size / (1024 * 1024)).toFixed(1);
            const storageNote = persistentStorage
                ? ''
                : ' El navegador podría borrar datos si necesita espacio.';
            toast('«' + track.title + '» guardada sin internet en este dispositivo (' + mb + ' MB).' + storageNote);
        } catch (error) {
            const reason = error?.name === 'QuotaExceededError'
                ? 'No hay suficiente espacio en el dispositivo.'
                : error?.message || 'Inténtalo de nuevo.';
            toast('No se pudo guardar «' + track.title + '» sin internet. ' + reason);
        } finally {
            activeOfflineDownloads.delete(track.video_id);
        }
    }

    /* ---------- Reproducción y fila de reproducción ---------- */

    function playQueue(tracks, index = 0) {
        state.queue = tracks;
        state.failures = 0;
        state.bag = [];
        state.played = [];
        state.refilledFor = null;
        state.wantsToPlay = true;
        load(index, { viaHistory: true });
        renderQueue();
    }

    function enqueueTrack(track) {
        if (!track?.video_id) return;

        const wasEmpty = state.queue.length === 0;
        state.queue.push(track);
        if (state.shuffle) state.bag.push(track);

        if (wasEmpty) {
            state.failures = 0;
            state.wantsToPlay = true;
            load(0);
        } else {
            renderQueue();
        }

        toast(`«${track.title}» añadida a la fila de reproducción`);
    }

    function enqueueTracks(tracks) {
        if (!Array.isArray(tracks) || !tracks.length) return;

        const wasEmpty = state.queue.length === 0;
        state.queue.push(...tracks);
        if (state.shuffle) state.bag.push(...shuffled(tracks));

        if (wasEmpty) {
            state.failures = 0;
            state.wantsToPlay = true;
            load(0);
        } else {
            renderQueue();
        }

        toast(`${tracks.length} canciones añadidas a la fila de reproducción`);
    }

    function removeFromQueue(removeIndex) {
        if (removeIndex < 0 || removeIndex >= state.queue.length) return;

        const removingCurrent = removeIndex === state.index;
        state.queue.splice(removeIndex, 1);

        if (state.queue.length === 0) {
            clearQueue();
            return;
        }

        if (removeIndex < state.index) {
            state.index--;
            renderQueue();
        } else if (removingCurrent) {
            const nextIdx = state.index % state.queue.length;
            state.index = -1; // la que sonaba ya no está: no entra en el historial
            load(nextIdx);
        } else {
            renderQueue();
        }
    }

    function clearQueue() {
        state.token++;
        clearTimeout(state.stallTimer);
        useDeck(local);
        release(local);
        state.queue = [];
        state.index = -1;
        state.bag = [];
        state.played = [];
        state.refilledFor = null;
        state.wantsToPlay = false;
        state.resolving = false;
        state.buffering = false;
        state.position = 0;
        ui.title.textContent = 'Nada sonando';
        ui.artist.textContent = 'Busca una canción para empezar';
        ui.duration.textContent = '0:00';
        ui.seek.disabled = true;
        ui.cover.classList.add('opacity-0');
        ui['mini-cover'].removeAttribute('src');
        renderProgress(0);
        setFavorite(false);
        clearGlow();
        refreshStatus();
        highlight();
        renderQueue();
    }

    function toggleQueuePanel(forceOpen) {
        const isOpen = ui['queue-panel'].dataset.open === 'true';
        const nextOpen = typeof forceOpen === 'boolean' ? forceOpen : !isOpen;

        ui['queue-panel'].dataset.open = String(nextOpen);
        ui['queue-toggle']?.setAttribute('data-open', String(nextOpen));
        ui['queue-toggle-desktop']?.setAttribute('data-open', String(nextOpen));

        if (nextOpen) {
            renderQueue();
            toggleSpeedPanel(false);
        }
    }

    /* ---------- Velocidad, volumen y modos ---------- */

    function setRate(rate) {
        state.rate = RATES.includes(rate) ? rate : 1;

        // defaultPlaybackRate es la que el navegador aplica al cargar la canción siguiente.
        local.defaultPlaybackRate = state.rate;
        local.playbackRate = state.rate;
        local.preservesPitch = true;
        youtube.playbackRate = state.rate;
        store('rate', state.rate);

        speedLabels.forEach((label) => (label.textContent = `${state.rate}×`));
        speedToggles.forEach((button) => (button.dataset.active = String(state.rate !== 1)));
        speedOptions.forEach((option) => {
            option.setAttribute('aria-checked', String(Number(option.dataset.speed) === state.rate));
        });
    }

    function toggleSpeedPanel(forceOpen) {
        const isOpen = ui['speed-panel'].dataset.open === 'true';
        const nextOpen = typeof forceOpen === 'boolean' ? forceOpen : !isOpen;

        ui['speed-panel'].dataset.open = String(nextOpen);
        speedToggles.forEach((button) => {
            button.dataset.open = String(nextOpen);
            button.setAttribute('aria-expanded', String(nextOpen));
        });

        if (nextOpen) {
            toggleQueuePanel(false);
        }
    }

    function applyVolume() {
        for (const deck of [local, youtube]) {
            deck.volume = state.volume;
            deck.muted = state.muted;
        }
    }

    function setShuffle(on, { silent = false } = {}) {
        state.shuffle = Boolean(on);
        state.bag = []; // se baraja de nuevo a partir de la canción que suena
        store('shuffle', state.shuffle ? '1' : '0');

        ui.shuffle.dataset.active = String(state.shuffle);
        ui.shuffle.setAttribute('aria-pressed', String(state.shuffle));
        ui.shuffle.title = state.shuffle ? 'Aleatorio activado' : 'Aleatorio';

        if (!silent) toast(state.shuffle ? 'Aleatorio activado' : 'Aleatorio desactivado');
    }

    function setDj(on, { silent = false } = {}) {
        state.dj = Boolean(on);
        state.refilledFor = null;
        store('dj', state.dj ? '1' : '0');

        ui.dj.dataset.active = String(state.dj);
        ui.dj.setAttribute('aria-pressed', String(state.dj));

        if (state.dj) refillDj();
        if (!silent) {
            toast(state.dj
                ? 'Modo DJ activado: mantiene la fila con música parecida'
                : 'Modo DJ desactivado');
        }
    }

    // Modo DJ: cuando quedan pocas canciones por delante, pide al servidor una
    // tanda que pegue con la que suena y la añade al final de la fila.
    async function refillDj() {
        const track = current();
        if (!state.dj || state.refilling || !track || state.refilledFor === track.video_id) return;

        const ahead = state.shuffle ? pendingBag().length : state.queue.length - 1 - state.index;
        if (ahead >= DJ_REFILL_AT) return;

        state.refilling = true;
        state.refilledFor = track.video_id;

        try {
            const { video_id, title, artist, thumbnail_url } = track;
            const more = await $wire.djMix({ video_id, title, artist, thumbnail_url }, state.queue.map((item) => item.video_id));
            const queued = new Set(state.queue.map((item) => item.video_id));
            const fresh = (Array.isArray(more) ? more : []).filter((item) => item?.video_id && !queued.has(item.video_id));

            if (state.dj && fresh.length) {
                state.queue.push(...fresh);
                if (state.shuffle) state.bag.push(...fresh);
                renderQueue();
                toast(`Modo DJ: ${fresh.length} canciones más en la fila`);
            }
        } catch {
            // sin conexión o servidor ocupado: se reintenta con la canción siguiente
        } finally {
            state.refilling = false;
        }
    }

    function renderQueue() {
        const count = state.queue.length;
        if (ui['queue-count']) ui['queue-count'].textContent = String(count);
        if (ui['queue-count-mobile']) ui['queue-count-mobile'].textContent = String(count);

        if (!ui['queue-list'] || !ui['queue-subtitle']) return;

        if (count === 0) {
            ui['queue-subtitle'].textContent = 'La fila está vacía';
            ui['queue-list'].innerHTML = `
                <li class="queue-empty">
                    No hay canciones en la fila. Pulsa una canción para reproducirla o usa «Añadir a la fila» para ir armando tu lista.
                </li>
            `;
            return;
        }

        const modes = [state.shuffle ? 'aleatorio' : '', state.dj ? 'modo DJ' : ''].filter(Boolean).join(' · ');
        ui['queue-subtitle'].textContent = `${count} ${count === 1 ? 'canción' : 'canciones'}${modes ? ` · ${modes}` : ''}`;

        ui['queue-list'].innerHTML = state.queue
            .map((track, idx) => {
                const active = idx === state.index;
                const thumb = escapeHtml(sized(track.thumbnail_url, 120));
                const title = escapeHtml(track.title);
                const artist = escapeHtml(track.artist || '');
                const dur = track.duration > 0 ? formatTime(track.duration) : '';

                return `
                    <li class="queue-item ${active ? 'is-active' : ''}" data-queue-index="${idx}">
                        <button type="button" data-queue-zoom="${idx}" class="cover-zoom-btn relative size-10 shrink-0 overflow-hidden rounded-lg bg-ink/10" title="Ver portada en grande">
                            <img src="${thumb}" alt="" loading="lazy" referrerpolicy="no-referrer" class="size-full object-cover">
                        </button>
                        <button type="button" data-queue-play="${idx}" class="min-w-0 flex-1 text-left">
                            <span class="queue-item-title block truncate text-xs font-semibold">${title}</span>
                            <span class="block truncate text-[11px] text-ink/60">${active ? 'Sonando ahora · ' : ''}${artist}</span>
                        </button>
                        ${dur ? `<span class="text-[11px] text-ink/45 tabular-nums">${dur}</span>` : ''}
                        <button type="button" data-queue-remove="${idx}" class="action-btn grid size-7 shrink-0 place-items-center rounded-full hover:text-danger" aria-label="Quitar de la fila">
                            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                                <path d="M6 6l12 12M18 6 6 18" />
                            </svg>
                        </button>
                    </li>
                `;
            })
            .join('');
    }

    /* ---------- Modal de portada en grande ---------- */

    function openCoverModal(track) {
        const target = track || current();
        if (!target?.thumbnail_url && !target?.video_id) return;

        state.modalTrack = target;
        const fallbackSrc = sized(target.thumbnail_url, 544) || `https://i.ytimg.com/vi/${target.video_id}/hqdefault.jpg`;
        const hiResSrc = highResCover(target);

        ui['cover-modal-img'].onerror = () => {
            if (ui['cover-modal-img'].src !== fallbackSrc) {
                ui['cover-modal-img'].src = fallbackSrc;
            }
        };
        ui['cover-modal-img'].src = hiResSrc;
        ui['cover-modal-title'].textContent = target.title || 'Canción';
        ui['cover-modal-artist'].textContent = target.artist || '';

        if (ui['cover-modal-download']) {
            const params = new URLSearchParams({
                title: target.title || 'Canción',
                artist: target.artist || '',
            });
            ui['cover-modal-download'].href = `/download/${encodeURIComponent(target.video_id)}?${params.toString()}`;
        }

        if (ui['cover-modal-offline-label']) {
            ui['cover-modal-offline-label'].textContent = offlineIds.has(target.video_id) ? 'En la app ✓' : 'Offline';
        }

        ui['cover-modal'].dataset.open = 'true';
    }

    function closeCoverModal() {
        if (ui['cover-modal']) {
            ui['cover-modal'].dataset.open = 'false';
        }
    }

    /* ---------- Carga de una canción ---------- */

    // viaHistory: no anota la canción que se deja en el historial de "anterior"
    // (se usa al volver atrás y al empezar una lista nueva).
    // fresh: reintento de la misma canción, que sigue por donde iba.
    async function load(index, { resumeAt = 0, fresh = false, viaHistory = false } = {}) {
        const track = state.queue[index];
        if (!track) return;

        const token = ++state.token;
        const leaving = current();
        clearTimeout(state.stallTimer);

        if (!fresh) {
            if (leaving && leaving !== track && !viaHistory) rememberPlayed(leaving);
            state.bag = state.bag.filter((item) => item !== track);
        }

        state.index = index;
        state.buffering = false;
        state.resumeAt = resumeAt;
        state.resolving = true;

        if (!fresh) {
            state.retries = 0;
            state.position = 0;
            state.recordPending = true;
            audio.pause();
            showTrack(track);
            loadFavorite(track);
        }
        refreshStatus();

        // Si se pulsa "siguiente" varias veces seguidas solo se carga la última;
        // un clic suelto no espera nada.
        const rapid = performance.now() - state.lastLoadAt < SKIP_DEBOUNCE;
        state.lastLoadAt = performance.now();
        if (rapid) {
            await wait(SKIP_DEBOUNCE);
            if (token !== state.token) return;
        }

        // 1. Guardada en el dispositivo: suena desde IndexedDB, también sin internet.
        if (offlineIds.has(track.video_id)) {
            const offlineRecord = await getOfflineTrack(track.video_id);
            if (token !== state.token) return;

            if (offlineRecord?.blob) {
                useDeck(local);
                if (currentBlobUrl) URL.revokeObjectURL(currentBlobUrl);
                currentBlobUrl = URL.createObjectURL(offlineRecord.blob);
                state.resolving = false;
                local.src = currentBlobUrl;

                if (state.wantsToPlay) {
                    play();
                    watchStall();
                }
                return refreshStatus();
            }
        }

        // 2. Si no, suena en el reproductor oficial de YouTube.
        useDeck(youtube);

        try {
            await youtube.prepare();
        } catch {
            if (token !== state.token) return;

            useDeck(local);
            state.resolving = false;
            state.wantsToPlay = false;
            refreshStatus();
            return toast(
                navigator.onLine === false
                    ? 'Sin conexión: solo pueden sonar las canciones guardadas.'
                    : 'No se pudo cargar el reproductor de YouTube. Inténtalo de nuevo.',
            );
        }
        if (token !== state.token) return;

        state.resolving = false;
        state.resumeAt = 0; // YouTube empieza directamente en ese segundo
        youtube.open(track.video_id, resumeAt, state.wantsToPlay);

        if (state.wantsToPlay) watchStall(START_TIMEOUT);
        refreshStatus();
    }

    // Primera fuente (vienen ordenadas de mejor a peor) que este navegador sabe
    // decodificar. Solo se usa al guardar una canción en el dispositivo.
    function pickSource(sources = [], exclude = new Set()) {
        const candidates = sources.filter((source) => !exclude.has(source.url));
        const mime = (source) => (source.codec ? `${source.mime_type}; codecs="${source.codec}"` : source.mime_type);

        return (
            candidates.find((source) => local.canPlayType(mime(source)) === 'probably') ??
            candidates.find((source) => local.canPlayType(mime(source)) !== '') ??
            candidates[0] ??
            null
        );
    }

    function play() {
        audio.play().catch((error) => {
            // Autoplay bloqueado por el navegador: queda en pausa hasta el próximo clic.
            // (AbortError = llegó otra canción; los fallos de red los atiende el evento "error".)
            if (error.name === 'NotAllowedError') {
                state.wantsToPlay = false;
                refreshStatus();
            }
        });
    }

    function toggle() {
        if (!current()) return;

        if (state.wantsToPlay) {
            state.wantsToPlay = false;
            audio.pause();
            return refreshStatus();
        }

        state.wantsToPlay = true;

        // Sin nada cargado (o tras un error) se vuelve a cargar por donde iba.
        if (audio.error || audio.readyState === 0) {
            return load(state.index, { resumeAt: state.position, fresh: true });
        }

        play();
        refreshStatus();
    }

    /* ---------- Orden de reproducción ---------- */

    // Aleatorio: canciones que aún no han sonado en esta vuelta, ya barajadas.
    // Si la bolsa se vacía se vuelve a barajar toda la fila (menos la que suena).
    function pendingBag() {
        const playing = current();
        state.bag = state.bag.filter((track) => track !== playing && state.queue.includes(track));

        if (!state.bag.length) {
            state.bag = shuffled(state.queue.filter((track) => track !== playing));
        }

        return state.bag;
    }

    // Índice de la canción que toca después de la actual. No cambia nada: se
    // puede consultar las veces que haga falta y siempre responde lo mismo.
    function upcomingIndex() {
        if (!state.queue.length) return -1;

        if (state.shuffle) {
            const [upcoming] = pendingBag();
            return upcoming ? state.queue.indexOf(upcoming) : state.index;
        }

        return (state.index + 1) % state.queue.length; // la fila es circular
    }

    function rememberPlayed(track) {
        state.played.push(track);
        if (state.played.length > 200) state.played.shift();
    }

    function next() {
        if (!state.queue.length) return;
        state.wantsToPlay = true;
        load(upcomingIndex());
    }

    function prev() {
        if (!state.queue.length) return;
        if (audio.currentTime > 3) {
            audio.currentTime = 0;
            return;
        }
        state.wantsToPlay = true;

        // En aleatorio "anterior" deshace el camino: vuelve a la que sonó antes
        // y deja la que se abandona como la siguiente.
        if (state.shuffle) {
            const leaving = current();

            while (state.played.length) {
                const index = state.queue.indexOf(state.played.pop());

                if (index >= 0 && index !== state.index) {
                    if (leaving) state.bag.unshift(leaving);
                    return load(index, { viaHistory: true });
                }
            }
        }

        load((state.index - 1 + state.queue.length) % state.queue.length, { viaHistory: true });
    }

    /* ---------- Recuperación de errores ---------- */

    // La canción se atascó o falló: se reintenta por donde iba y, si sigue sin sonar, se salta.
    function recover() {
        if (!current()) return;
        if (state.retries >= MAX_RETRIES) return giveUp();

        state.retries++;
        load(state.index, { resumeAt: state.position, fresh: true });
    }

    // Motivos por los que YouTube no deja sonar un video (códigos de su evento onError).
    function youtubeFailure(code, title) {
        if (code === 100) return `«${title}» ya no está disponible en YouTube.`;
        if (code === 101 || code === 150) return `«${title}» no se puede reproducir fuera de YouTube.`;

        return null; // fallo pasajero: merece un reintento
    }

    function giveUp(reason = null) {
        const track = current();
        const why = reason ?? `No se pudo reproducir «${track.title}».`;
        state.failures++;

        if (state.failures < Math.min(state.queue.length, MAX_SKIPPED)) {
            toast(`${why} Pasando a la siguiente…`);
            return next();
        }

        state.wantsToPlay = false;
        audio.pause();
        refreshStatus();
        toast(state.queue.length > 1 ? `${why} La reproducción se ha detenido.` : why);
    }

    function watchStall(timeout = STALL_TIMEOUT) {
        clearTimeout(state.stallTimer);
        state.stallTimer = setTimeout(() => {
            if (!state.wantsToPlay || state.resolving) return;

            // El navegador no deja que el video arranque solo: hace falta un toque en él.
            if (audio === youtube && youtube.blocked()) {
                state.wantsToPlay = false;
                refreshStatus();
                return toast('Pulsa reproducir en el video de YouTube para empezar.');
            }

            if (audio.readyState < HTMLMediaElement.HAVE_FUTURE_DATA) recover();
        }, timeout);
    }

    /* ---------- Eventos del reproductor activo ---------- */

    // Los dos reproductores comparten manejadores, pero solo se atiende al activo.
    function onAudio(type, handler) {
        for (const deck of [local, youtube]) {
            deck.addEventListener(type, (event) => {
                if (deck === audio) handler(event);
            });
        }
    }

    onAudio('error', () => {
        if (state.resolving || !audio.error) return;

        const reason = audio === youtube ? youtubeFailure(audio.error.code, current()?.title ?? '') : null;
        reason ? giveUp(reason) : recover();
    });

    onAudio('waiting', () => {
        state.buffering = true;
        watchStall();
        refreshStatus();
    });

    onAudio('canplay', () => {
        state.buffering = false;
        clearTimeout(state.stallTimer);
        refreshStatus();
    });

    onAudio('playing', () => {
        state.buffering = false;
        state.wantsToPlay = true; // también si se pulsó reproducir en el propio video
        state.retries = 0;
        state.failures = 0;
        clearTimeout(state.stallTimer);
        refreshStatus();
        recordPlay();
        refillDj();
    });

    // Anota la canción en "Escuchadas recientemente" y en el resumen mensual una sola vez por carga.
    function recordPlay() {
        const track = current();
        if (!state.recordPending || !track) return;
        state.recordPending = false;

        const { video_id, title, artist, thumbnail_url } = track;
        const duration = Math.round(audio.duration || track.duration || 210);
        $wire
            .recordPlay({ video_id, title, artist, thumbnail_url, duration })
            .then(() => Livewire.dispatch('play-recorded'))
            .catch(() => {}); // el historial es accesorio: si falla, la música sigue
    }

    onAudio('pause', () => {
        // Pausa externa (auriculares, sistema…): respeta la intención de parar.
        if (!state.resolving && !audio.ended) {
            state.wantsToPlay = false;
        }
        refreshStatus();
    });

    onAudio('ended', next);

    function onMetadata() {
        if (state.resumeAt > 0) {
            audio.currentTime = Math.min(state.resumeAt, Math.max(0, audio.duration - 1));
        }
        state.resumeAt = 0;
        audio.playbackRate = state.rate;
        ui.seek.disabled = false;
        ui.duration.textContent = formatTime(audio.duration);
    }

    onAudio('loadedmetadata', onMetadata);

    onAudio('timeupdate', () => {
        // Al cambiar o perder la fuente el navegador emite un timeupdate con 0:
        // no debe pisar la posición desde la que hay que reanudar.
        if (state.resolving || state.resumeAt > 0 || audio.readyState === HTMLMediaElement.HAVE_NOTHING) return;
        state.position = audio.currentTime;
        if (!state.seeking) renderProgress(audio.currentTime);
    });

    /* ---------- Interfaz ---------- */

    function refreshStatus() {
        const status = !current()
            ? 'idle'
            : state.resolving || state.buffering || (state.wantsToPlay && audio.paused)
              ? 'loading'
              : audio.paused
                ? 'paused'
                : 'playing';

        if (root.dataset.status !== status) {
            root.dataset.status = status;
            highlight();
        }
        ui.toggle.setAttribute('aria-label', state.wantsToPlay ? 'Pausar' : 'Reproducir');
    }

    function showTrack(track) {
        ui.title.textContent = track.title;
        ui.artist.textContent = track.artist;
        ui.duration.textContent = formatTime(track.duration);
        ui.seek.disabled = true;
        renderProgress(0);
        setFavorite(false);

        ui.cover.classList.add('opacity-0');
        ui.cover.onload = () => ui.cover.classList.remove('opacity-0');
        ui.cover.src = sized(track.thumbnail_url, 226);
        ui['mini-cover'].src = sized(track.thumbnail_url, 226);

        updateGlow(track);
        highlight();
        renderQueue();
        syncOfflineBadges();

        if ('mediaSession' in navigator) {
            navigator.mediaSession.metadata = new MediaMetadata({
                title: track.title,
                artist: track.artist,
                artwork: track.thumbnail_url ? [{ src: sized(track.thumbnail_url, 544) }] : [],
            });
        }
    }

    function renderProgress(time) {
        const duration = audio.duration || current()?.duration || 0;
        const ratio = duration > 0 && Number.isFinite(duration) ? Math.min(1, time / duration) : 0;

        ui.current.textContent = formatTime(time);
        ui.seek.style.setProperty('--progress', `${ratio * 100}%`);
        ui['seek-wrap'].style.setProperty('--progress', `${ratio * 100}%`);
        ui['mini-ring'].style.strokeDashoffset = String(100 - ratio * 100);
        ui['mini-bar'].style.width = `${ratio * 100}%`;
        ui['mini-time'].textContent = formatTime(time);
        if (!state.seeking) ui.seek.value = Math.round(ratio * 1000);
    }

    function renderVolume() {
        const level = state.muted ? 0 : state.volume;

        ui.volume.value = Math.round(level * 100);
        ui.volume.style.setProperty('--progress', `${level * 100}%`);
        ui.mute.setAttribute('aria-label', level === 0 ? 'Activar sonido' : 'Silenciar');
        root.dataset.muted = String(level === 0);
    }

    function setFavorite(active) {
        ui.favorite.dataset.active = String(Boolean(active));
        ui.favorite.setAttribute('aria-pressed', String(Boolean(active)));
    }

    function toast(message) {
        ui.toast.textContent = message;
        ui.toast.dataset.show = 'true';
        clearTimeout(state.toastTimer);
        state.toastTimer = setTimeout(() => (ui.toast.dataset.show = 'false'), 3500);
    }

    // Resalta la fila que suena en cualquier lista. Se hace con una regla CSS
    // (y no tocando las filas) para que sobreviva a los re-render de Livewire.
    // Los colores salen de las variables del tema, así que vale para claro y oscuro.
    function highlight() {
        const id = current()?.video_id;
        if (!id || !/^[\w-]{11}$/.test(id)) {
            ui.highlight.textContent = '';
            return;
        }

        const row = `[data-video-id="${id}"]`;
        const running = root.dataset.status === 'playing' ? `${row} .track-eq i { animation-play-state: running; }` : '';

        ui.highlight.textContent = `
            ${row} { background: color-mix(in srgb, var(--glow-1) 18%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--glow-1) 30%, transparent); }
            ${row} .track-title, ${row} .track-eq { color: color-mix(in srgb, var(--glow-1) 42%, var(--color-ink)); font-weight: 600; }
            ${row} .track-index { display: none; }
            ${row} .track-eq { display: flex; }
            ${running}
        `;
    }

    /* ---------- Iluminación ambiental ---------- */

    const isDark = () => document.documentElement.dataset.scheme !== 'light';

    // Lee los píxeles de la portada y deriva dos colores dominantes.
    function updateGlow(track) {
        const apply = (palette) => isCurrent(track) && applyGlow(palette);
        const fallback = () => apply(fallbackPalette(track.video_id));

        if (!track.thumbnail_url) return fallback();

        const image = new Image();
        image.crossOrigin = 'anonymous'; // necesario para leer píxeles de otro dominio
        image.referrerPolicy = 'no-referrer';
        image.onerror = fallback;
        image.onload = () => {
            try {
                apply(extractPalette(image));
            } catch {
                fallback(); // el host no envía CORS: el canvas queda "contaminado"
            }
        };
        image.src = sized(track.thumbnail_url, 96);
    }

    function extractPalette(image) {
        const size = 24;
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = size;

        const context = canvas.getContext('2d', { willReadFrequently: true });
        context.drawImage(image, 0, 0, size, size);
        const { data } = context.getImageData(0, 0, size, size);

        // Agrupa los píxeles en 12 familias de tono y puntúa cuánto color aporta cada una.
        const families = new Map();
        for (let i = 0; i < data.length; i += 4) {
            const [h, s, l] = toHsl(data[i], data[i + 1], data[i + 2]);
            if (s < 0.15 || l < 0.1 || l > 0.92) continue; // grises, negros y blancos no tiñen

            const key = Math.round(h / 30) % 12;
            const family = families.get(key) ?? { key, r: 0, g: 0, b: 0, count: 0, score: 0 };
            family.r += data[i];
            family.g += data[i + 1];
            family.b += data[i + 2];
            family.count++;
            family.score += s * (1 - Math.abs(l - 0.5));
            families.set(key, family);
        }

        const ranked = [...families.values()].sort((a, b) => b.score - a.score);
        if (!ranked.length) {
            return neutralPalette(); // portada en blanco y negro
        }

        const average = (family) => toHsl(family.r / family.count, family.g / family.count, family.b / family.count);
        const distance = (a, b) => Math.min(Math.abs(a - b), 12 - Math.abs(a - b));

        const first = ranked[0];
        const second = ranked.find((family) => distance(family.key, first.key) >= 2 && family.score > first.score * 0.2);

        const [h1, s1] = average(first);
        const [h2, s2] = second ? average(second) : [(h1 + 40) % 360, s1];

        return paletteFrom(h1, s1, h2, s2);
    }

    const tone = (h, s, l) => `hsl(${Math.round(h)} ${Math.round(s)}% ${Math.round(l)}%)`;

    // Sin color que leer: luz neutra y cristal de hielo.
    const neutralPalette = () =>
        isDark()
            ? { colors: [tone(215, 12, 46), tone(35, 10, 44)], crystal: [tone(202, 32, 46), tone(258, 26, 42)] }
            : { colors: [tone(215, 12, 58), tone(35, 12, 60)], crystal: [tone(198, 55, 84), tone(262, 45, 86)] };

    // Dos lecturas del mismo par de tonos: apagada para la luz de la página
    // (interfaz sobria) y más viva para los botones de cristal. En un tema
    // oscuro el cristal es profundo, como vidrio tintado; en uno claro, pálido.
    function paletteFrom(h1, s1, h2, s2) {
        const muted = (s) => Math.min(54, Math.max(32, s * 72));
        const jewel = (s) => Math.min(90, Math.max(60, s * 125));

        return isDark()
            ? {
                  colors: [tone(h1, muted(s1), 52), tone(h2, muted(s2), 48)],
                  crystal: [tone(h1, jewel(s1) - 14, 50), tone(h2, jewel(s2) - 14, 43)],
              }
            : {
                  colors: [tone(h1, muted(s1), 56), tone(h2, muted(s2), 54)],
                  crystal: [tone(h1, jewel(s1), 80), tone(h2, jewel(s2), 77)],
              };
    }

    function toHsl(r, g, b) {
        r /= 255;
        g /= 255;
        b /= 255;

        const max = Math.max(r, g, b);
        const min = Math.min(r, g, b);
        const l = (max + min) / 2;
        const d = max - min;
        if (d === 0) return [0, 0, l];

        const s = d / (1 - Math.abs(2 * l - 1));
        const h = max === r ? ((g - b) / d) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;

        return [(h * 60 + 360) % 360, s, l];
    }

    // Sin portada legible: un tono estable derivado del ID, para que cada canción tenga su luz.
    function fallbackPalette(videoId) {
        const hue = [...videoId].reduce((sum, char) => (sum * 31 + char.charCodeAt(0)) % 360, 7);

        return paletteFrom(hue, 0.6, (hue + 45) % 360, 0.6);
    }

    const GLOW_VARIABLES = ['--glow-1', '--glow-2', '--crystal-1', '--crystal-2'];

    function applyGlow(palette = state.glow) {
        if (!palette) return;
        state.glow = palette;

        const values = [...palette.colors, ...palette.crystal];
        for (const element of [document.documentElement, root]) {
            GLOW_VARIABLES.forEach((name, index) => element.style.setProperty(name, values[index]));
        }
        highlight();
    }

    // Sin canción, la página vuelve a la luz propia del tema.
    function clearGlow() {
        state.glow = null;
        for (const element of [document.documentElement, root]) {
            GLOW_VARIABLES.forEach((name) => element.style.removeProperty(name));
        }
    }

    /* ---------- Controles ---------- */

    ui.toggle.addEventListener('click', toggle);
    ui.next.addEventListener('click', next);
    ui.prev.addEventListener('click', prev);
    ui.shuffle.addEventListener('click', () => {
        setShuffle(!state.shuffle);
        renderQueue();
    });
    ui.dj.addEventListener('click', () => {
        setDj(!state.dj);
        renderQueue();
    });

    ui.artist?.addEventListener('click', () => {
        const track = current();
        if (track?.artist) navigateToArtist(track.artist);
    });

    ui['cover-trigger']?.addEventListener('click', () => {
        if (current()) openCoverModal(current());
    });

    ui['cover-backdrop']?.addEventListener('click', closeCoverModal);
    ui['cover-close']?.addEventListener('click', closeCoverModal);

    ui['cover-modal-artist']?.addEventListener('click', () => {
        const artistName = state.modalTrack?.artist;
        closeCoverModal();
        if (artistName) navigateToArtist(artistName);
    });

    ui['cover-modal-enqueue']?.addEventListener('click', () => {
        if (state.modalTrack?.video_id) {
            enqueueTrack(state.modalTrack);
            closeCoverModal();
        }
    });

    ui['cover-modal-offline']?.addEventListener('click', () => {
        if (state.modalTrack?.video_id) {
            toggleTrackOffline(state.modalTrack);
        }
    });

    ui['offline-btn']?.addEventListener('click', () => {
        const track = current();
        if (track?.video_id) {
            toggleTrackOffline(track);
        }
    });

    ui['cover-modal-play']?.addEventListener('click', () => {
        const target = state.modalTrack;
        if (!target?.video_id) return;
        closeCoverModal();

        const existingIdx = state.queue.findIndex((t) => t.video_id === target.video_id);
        if (existingIdx >= 0) {
            if (existingIdx === state.index) {
                toggle();
            } else {
                state.wantsToPlay = true;
                load(existingIdx);
            }
            return;
        }

        state.queue.unshift(target);
        if (state.index >= 0) state.index++; // la que sonaba se ha desplazado un puesto
        state.failures = 0;
        state.wantsToPlay = true;
        load(0);
        renderQueue();
    });

    ui['queue-toggle']?.addEventListener('click', () => toggleQueuePanel());
    ui['queue-toggle-desktop']?.addEventListener('click', () => toggleQueuePanel());
    ui['queue-close']?.addEventListener('click', () => toggleQueuePanel(false));
    ui['queue-clear']?.addEventListener('click', () => clearQueue());

    ui['queue-list']?.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('[data-queue-remove]');
        if (removeBtn) {
            removeFromQueue(Number(removeBtn.dataset.queueRemove));
            return;
        }

        const zoomBtn = event.target.closest('[data-queue-zoom]');
        if (zoomBtn) {
            const idx = Number(zoomBtn.dataset.queueZoom);
            if (state.queue[idx]) openCoverModal(state.queue[idx]);
            return;
        }

        const playBtn = event.target.closest('[data-queue-play]');
        if (playBtn) {
            const idx = Number(playBtn.dataset.queuePlay);
            if (idx === state.index) {
                toggle();
            } else if (state.queue[idx]) {
                state.wantsToPlay = true;
                load(idx);
            }
        }
    });

    speedToggles.forEach((button) => button.addEventListener('click', () => toggleSpeedPanel()));

    ui['speed-panel'].addEventListener('click', (event) => {
        const option = event.target.closest('[data-speed]');
        if (!option) return;

        setRate(Number(option.dataset.speed));
        toggleSpeedPanel(false);
    });

    // Un clic fuera del panel de velocidad lo cierra.
    document.addEventListener('click', (event) => {
        const inside = event.target.closest('[data-el="speed-panel"], [data-speed-toggle]');
        if (!inside && ui['speed-panel'].dataset.open === 'true') toggleSpeedPanel(false);
    });

    const seekTime = () => (ui.seek.value / 1000) * (audio.duration || 0);

    ui.seek.addEventListener('input', () => {
        state.seeking = true;
        renderProgress(seekTime());
    });

    ui.seek.addEventListener('change', () => {
        if (Number.isFinite(audio.duration)) {
            const target = seekTime();
            audio.currentTime = target;
            state.position = target;
            renderProgress(target);
        }
        state.seeking = false;
    });

    ui.volume.addEventListener('input', () => {
        state.muted = false;
        state.volume = ui.volume.value / 100;
        store('volume', state.volume);
        applyVolume();
        renderVolume();
    });

    ui.mute.addEventListener('click', () => {
        state.muted = !state.muted;
        if (!state.muted && state.volume === 0) state.volume = 0.5;
        applyVolume();
        renderVolume();
    });

    ui.favorite.addEventListener('click', async () => {
        const track = current();
        if (!track) return;

        const { video_id, title, artist, thumbnail_url } = track;
        const favorite = await $wire.toggleFavorite({ video_id, title, artist, thumbnail_url });

        if (isCurrent(track)) setFavorite(favorite);
        Livewire.dispatch('library-changed'); // las páginas refrescan sus corazones
    });

    // Canción de la fila o tarjeta sobre la que ocurre un evento.
    function trackFrom(element) {
        const row = element?.closest?.('[data-track]');
        if (!row?.dataset.track) return null;

        try {
            return JSON.parse(row.dataset.track);
        } catch {
            return null; // JSON no válido
        }
    }

    // Delegación global de clics para reproducir, encolar, guardar offline y ver portadas en grande.
    document.addEventListener('click', (event) => {
        const offlineTrigger = event.target.closest('[data-save-offline]');
        if (offlineTrigger) {
            event.preventDefault();
            const track = trackFrom(offlineTrigger);
            if (track) toggleTrackOffline(track);
            return;
        }

        const zoomTrigger = event.target.closest('[data-zoom-cover]');
        if (zoomTrigger) {
            event.preventDefault();
            const rawAttr = zoomTrigger.getAttribute('data-zoom-cover');
            const row = zoomTrigger.closest('[data-track]');
            const rawData = rawAttr && rawAttr.startsWith('{') ? rawAttr : row?.dataset.track;
            if (rawData) {
                try {
                    openCoverModal(JSON.parse(rawData));
                } catch {
                    // JSON no válido
                }
            }
            return;
        }

        const enqueueTrigger = event.target.closest('[data-enqueue]');
        if (enqueueTrigger) {
            const track = trackFrom(enqueueTrigger);
            if (track) enqueueTrack(track);
            return;
        }

        const enqueueAllTrigger = event.target.closest('[data-enqueue-all]');
        if (enqueueAllTrigger) {
            const list = enqueueAllTrigger.closest('[data-track-list]');
            if (list) {
                const tracks = [...list.querySelectorAll('[data-track]')].map((row) => JSON.parse(row.dataset.track));
                enqueueTracks(tracks);
            }
            return;
        }

        const trigger = event.target.closest('[data-play], [data-play-all]');
        const list = trigger?.closest('[data-track-list]');
        if (!list) return;

        const rows = [...list.querySelectorAll('[data-track]')];
        const tracks = rows.map((row) => JSON.parse(row.dataset.track));
        if (!tracks.length) return;

        // "Aleatorio" de una lista: enciende el modo y empieza por una canción al azar.
        if (trigger.hasAttribute('data-shuffle')) {
            setShuffle(true, { silent: true });
            return playQueue(tracks, Math.floor(Math.random() * tracks.length));
        }

        const index = Math.max(0, rows.indexOf(trigger.closest('[data-track]')));

        // Pulsar la canción que ya está cargada alterna play/pausa (y adopta esta lista como cola).
        if (trigger.hasAttribute('data-play') && isCurrent(tracks[index])) {
            state.queue = tracks;
            state.index = index;
            state.bag = [];
            renderQueue();
            return toggle();
        }

        playQueue(tracks, index);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (ui['cover-modal']?.dataset.open === 'true') {
                closeCoverModal();
                return;
            }
            if (ui['speed-panel'].dataset.open === 'true') {
                toggleSpeedPanel(false);
                return;
            }
            if (ui['queue-panel']?.dataset.open === 'true') {
                toggleQueuePanel(false);
                return;
            }
        }

        if (event.code !== 'Space' || event.target.closest('input, textarea, select, button, a, [contenteditable]')) return;
        event.preventDefault();
        toggle();
    });

    // Teclas multimedia, auriculares y pantalla de bloqueo.
    if ('mediaSession' in navigator) {
        const actions = {
            play: () => state.wantsToPlay || toggle(),
            pause: () => state.wantsToPlay && toggle(),
            previoustrack: prev,
            nexttrack: next,
            seekto: ({ seekTime: time }) => (audio.currentTime = time),
        };

        for (const [action, handler] of Object.entries(actions)) {
            try {
                navigator.mediaSession.setActionHandler(action, handler);
            } catch {
                // acción no soportada por este navegador
            }
        }
    }

    // Eventos que emiten las páginas Livewire (Search / Library).
    Livewire.on('favorite-changed', (payload) => {
        const { videoId, favorite } = detail(payload);

        if (current()?.video_id === videoId) setFavorite(favorite);
    });

    // Una canción excluida sale de la fila; si era la que sonaba, pasa a la siguiente.
    Livewire.on('track-excluded', (payload) => {
        const { videoId } = detail(payload);

        for (let index = state.queue.length - 1; index >= 0; index--) {
            if (state.queue[index].video_id === videoId) removeFromQueue(index);
        }
    });

    Livewire.on('toast', (payload) => toast(detail(payload).message ?? ''));

    // «Descargar»: las canciones de YouTube abren Downer, el descargador, en
    // otra pestaña; los archivos que subiste se bajan aquí mismo.
    document.addEventListener('click', async (event) => {
        const link = event.target.closest?.('a[download][href*="/download/"]');
        if (!link || link.dataset.checked === '1') return;

        event.preventDefault();
        const url = new URL(link.href, location.origin);
        url.searchParams.set('check', '1');

        const result = await fetch(url, { headers: { Accept: 'application/json' } })
            .then((response) => response.json())
            .catch(() => null);

        if (result?.downloader_url) {
            window.open(result.downloader_url, '_blank', 'noopener');
            toast('Abriendo Downer para descargar la canción…');
            return;
        }

        if (!result) {
            toast('No se pudo comprobar la canción. Revisa tu conexión.');
            return;
        }

        link.dataset.checked = '1';
        link.click();
        delete link.dataset.checked;
    });

    Livewire.on('offline-remove-blob', (payload) => {
        const { videoId } = detail(payload);
        if (videoId) {
            removeTrackOffline(videoId, { notify: true });
        }
    });

    document.addEventListener('livewire:navigated', () => {
        applyGlow();
        syncOfflineBadges();
        youtube.place();
    });

    window.addEventListener('resize', () => youtube.place());
    window.addEventListener('orientationchange', () => youtube.place());

    // Al cambiar de tema, la luz de la canción se recalcula para el nuevo esquema (claro u oscuro).
    window.addEventListener('onda:theme-applied', () => {
        const track = current();
        if (track) updateGlow(track);
    });

    if (window.Livewire?.hook) {
        window.Livewire.hook('morph.updated', () => syncOfflineBadges());
    }

    /* ---------- Arranque ---------- */

    const savedVolume = parseFloat(store('volume'));
    state.volume = Number.isFinite(savedVolume) ? Math.min(1, Math.max(0, savedVolume)) : 0.8;
    applyVolume();
    renderVolume();
    setRate(parseFloat(store('rate')));
    setShuffle(store('shuffle') === '1', { silent: true });
    setDj(store('dj') === '1', { silent: true });
    refreshStatus();
    renderQueue();
    syncOfflineBadges();
    (window.requestIdleCallback || ((run) => setTimeout(run, 2000)))(() => backfillOfflineCovers());

    // Útil desde la consola o desde otros scripts.
    window.musicPlayer = {
        playQueue,
        enqueueTrack,
        enqueueTracks,
        openCoverModal,
        toggleTrackOffline,
        removeTrackOffline,
        toggle,
        next,
        prev,
        setRate,
        setShuffle,
        setDj,
        state,
    };
    /*
     | Posición del reproductor: anclado abajo, flotando donde lo dejes o
     | minimizado en un círculo. Se arrastra con el asa (o el círculo) y
     | player-skin.js lo recuerda en este navegador.
     */
    const skin = () => window.OndaPlayerSkin;
    const EDGE = 8;

    function placeAt(element, point) {
        const box = element.getBoundingClientRect();
        const x = Math.max(EDGE, Math.min(window.innerWidth - box.width - EDGE, point.x));
        const y = Math.max(EDGE, Math.min(window.innerHeight - box.height - EDGE, point.y));

        ui.dock.style.setProperty('--player-x', `${Math.round(x)}px`);
        ui.dock.style.setProperty('--player-y', `${Math.round(y)}px`);

        return { x: Math.round(x), y: Math.round(y) };
    }

    function syncDockSpace() {
        const docked = ui.dock.dataset.layout === 'docked';
        const height = docked ? ui.dock.getBoundingClientRect().height : 0;

        document.documentElement.style.setProperty('--dock-space', `${Math.round(height)}px`);
        document.documentElement.dataset.playerLayout = ui.dock.dataset.layout;
    }

    function applyLayout(settings = skin()?.get()) {
        if (!settings) return;

        ui.dock.dataset.layout = settings.layout;

        if (settings.layout === 'floating' && settings.position) placeAt(ui.frame, settings.position);
        if (settings.layout === 'mini') {
            placeAt(ui.frame, settings.miniPosition ?? {
                x: window.innerWidth - ui.frame.getBoundingClientRect().width - 24,
                y: window.innerHeight - ui.frame.getBoundingClientRect().height - 24,
            });
        }

        // Los paneles de fila y velocidad no caben en el círculo.
        if (settings.layout === 'mini') root.querySelectorAll('[data-open="true"]').forEach((el) => (el.dataset.open = 'false'));

        syncDockSpace();
    }

    function setLayout(layout, extra = {}) {
        applyLayout(skin()?.save({ layout, ...extra }));
    }

    function draggable(handle, layoutWhileDragging, key) {
        let start = null;

        handle.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 || event.target.closest('button:not([data-el="grip"])')) return;

            const box = ui.frame.getBoundingClientRect();
            start = { pointer: event.pointerId, dx: event.clientX - box.left, dy: event.clientY - box.top, moved: false, x: event.clientX, y: event.clientY };
            handle.setPointerCapture(event.pointerId);
        });

        handle.addEventListener('pointermove', (event) => {
            if (!start || event.pointerId !== start.pointer) return;
            if (!start.moved && Math.hypot(event.clientX - start.x, event.clientY - start.y) < 4) return;

            if (!start.moved) {
                start.moved = true;
                if (ui.dock.dataset.layout !== layoutWhileDragging) {
                    ui.dock.dataset.layout = layoutWhileDragging;
                    // Al soltarse del borde, el reproductor se encoge: el asa (centrada) sigue bajo el puntero.
                    start.dx = ui.frame.getBoundingClientRect().width / 2;
                    syncDockSpace();
                }
                ui.dock.dataset.dragging = 'true';
            }

            placeAt(ui.frame, { x: event.clientX - start.dx, y: event.clientY - start.dy });
        });

        const finish = (event) => {
            if (!start || event.pointerId !== start.pointer) return;

            const moved = start.moved;
            start = null;
            delete ui.dock.dataset.dragging;
            if (!moved) return;

            const box = ui.frame.getBoundingClientRect();
            skin()?.save({ layout: layoutWhileDragging, [key]: { x: Math.round(box.left), y: Math.round(box.top) } });
            handle.dataset.justDragged = 'true';
            setTimeout(() => delete handle.dataset.justDragged, 0);
        };

        handle.addEventListener('pointerup', finish);
        handle.addEventListener('pointercancel', finish);
    }

    draggable(ui.grip, 'floating', 'position');
    draggable(ui['mini-disc'], 'mini', 'miniPosition');

    ui.grip.addEventListener('dblclick', () => setLayout('docked'));
    ui['dock-btn'].addEventListener('click', () => setLayout('docked'));
    ui.minimize.addEventListener('click', () => setLayout('mini'));
    ui.expand.addEventListener('click', () => {
        const settings = skin()?.get();
        setLayout(settings?.position ? 'floating' : 'docked');
    });

    // Los botones del círculo hacen lo mismo que los del reproductor completo.
    root.querySelectorAll('[data-mini]').forEach((button) => {
        button.addEventListener('click', (event) => {
            if (ui['mini-disc'].dataset.justDragged) return event.preventDefault();
            ui[button.dataset.mini]?.click();
        });
    });

    // Tocar la barra del círculo también mueve la canción.
    root.querySelector('.player-mini-bar').addEventListener('click', (event) => {
        if (ui.seek.disabled) return;
        const box = event.currentTarget.getBoundingClientRect();
        ui.seek.value = Math.round(((event.clientX - box.left) / box.width) * 1000);
        ui.seek.dispatchEvent(new Event('input'));
        ui.seek.dispatchEvent(new Event('change'));
    });

    // Fondo en video del reproductor (Perfil → Reproductor): un <video> mudo en bucle detrás de los controles.
    function syncPanelVideo(url) {
        let video = ui.panel.querySelector('.player-panel-video');

        if (!url) {
            video?.remove();
            return;
        }

        if (!video) {
            video = document.createElement('video');
            video.className = 'player-panel-video';
            video.muted = true;
            video.loop = true;
            video.playsInline = true;
            video.setAttribute('aria-hidden', 'true');
            ui.panel.prepend(video);
        }

        if (video.dataset.src !== url) {
            video.dataset.src = url;
            video.src = url;
        }

        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) video.play().catch(() => {});
    }

    window.addEventListener('onda:player-skin-changed', (event) => {
        if (event.detail.layout !== ui.dock.dataset.layout) applyLayout(event.detail);
        syncPanelVideo(event.detail.panelVideo);
    });

    document.addEventListener('visibilitychange', () => {
        const video = ui.panel.querySelector('.player-panel-video');
        if (video) document.hidden ? video.pause() : video.play().catch(() => {});
    });

    if (skin()?.get().panelFill === 'image') syncPanelVideo(skin()?.panelVideo());

    window.addEventListener('resize', () => applyLayout());
    new ResizeObserver(syncDockSpace).observe(ui.dock);
    applyLayout();
</script>

@endscript
