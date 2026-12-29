{{--
    Perfil → Reproductor: color o imagen de la barra de progreso, grosor,
    transparencia, opacidad, color del modo minimizado y posición.
    Todo lo guarda player-skin.js en este navegador, así que el servidor no
    interviene (wire:ignore) y cada cambio se ve al instante en el reproductor.
--}}
@php
    $swatches = ['#1ed760', '#ff4d8d', '#f59e0b', '#38bdf8', '#a78bfa', '#f43f5e', '#ffffff', '#0a0a0a'];
@endphp
<section wire:ignore class="glass min-w-0 rounded-3xl p-5 sm:p-6 xl:col-span-2" aria-labelledby="player-skin-heading"
    x-data="{
        s: window.OndaPlayerSkin?.get() ?? {},
        image: window.OndaPlayerSkin?.image() ?? null,
        busy: false,
        error: '',
        swatches: @js($swatches),
        set(change) {
            this.s = window.OndaPlayerSkin.save(change);
        },
        async pick(event) {
            const file = event.target.files[0];
            event.target.value = '';
            if (! file) return;

            this.error = '';
            this.busy = true;

            try {
                this.s = await window.OndaPlayerSkin.setImage(file);
                this.image = window.OndaPlayerSkin.image();
            } catch (problem) {
                this.error = problem?.message || 'No se pudo usar esa imagen. Prueba con otra.';
            } finally {
                this.busy = false;
            }
        },
        async removeImage() {
            this.s = await window.OndaPlayerSkin.clearImage();
            this.image = null;
        },
        async resetAll() {
            this.s = await window.OndaPlayerSkin.reset();
            this.image = null;
        },
        percent(value, min, max) {
            return ((value - min) / (max - min) * 100) + '%';
        },
    }"
    x-on:onda:player-skin-changed.window="s = { ...$event.detail }; image = $event.detail.image"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="player-skin-heading" class="section-title text-ink">Reproductor</h2>
            <p class="mt-0.5 text-sm text-ink/60">Dale tu estilo a la barra de progreso y al reproductor. Los cambios se ven al momento abajo.</p>
        </div>
        <button type="button" x-on:click="resetAll()" class="btn-secondary rounded-full px-4 py-2 text-xs font-medium whitespace-nowrap transition">Restablecer todo</button>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-x-8 gap-y-6 lg:grid-cols-2">
        {{-- Relleno de la barra --}}
        <div>
            <p class="text-sm font-semibold text-ink">Relleno de la barra de progreso</p>

            <div class="mt-3 inline-flex rounded-full bg-ink/8 p-1 text-xs font-medium" role="radiogroup" aria-label="Relleno de la barra">
                <template x-for="[value, label] in [['theme', 'Tema'], ['color', 'Color'], ['image', 'Imagen']]" :key="value">
                    <button
                        type="button"
                        role="radio"
                        x-bind:aria-checked="s.fill === value"
                        x-on:click="value === 'image' && ! image ? $refs.seekImage.click() : set({ fill: value })"
                        x-bind:class="s.fill === value ? 'bg-ink text-paper' : 'text-ink/70 hover:text-ink'"
                        class="rounded-full px-4 py-1.5 transition"
                        x-text="label"
                    ></button>
                </template>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2" x-show="s.fill === 'color'" x-cloak>
                <template x-for="color in swatches" :key="color">
                    <button
                        type="button"
                        class="size-7 rounded-full border border-ink/15 transition hover:scale-110"
                        x-bind:style="{ background: color }"
                        x-bind:class="s.color === color && 'ring-2 ring-ink ring-offset-2 ring-offset-paper'"
                        x-bind:aria-label="'Usar el color ' + color"
                        x-on:click="set({ fill: 'color', color })"
                    ></button>
                </template>
                <label class="relative grid size-7 cursor-pointer place-items-center overflow-hidden rounded-full border border-ink/15 text-[10px] text-ink/70" title="Otro color">
                    +
                    <input type="color" class="absolute inset-0 cursor-pointer opacity-0" x-bind:value="s.color" x-on:input="set({ fill: 'color', color: $event.target.value })" aria-label="Elegir otro color">
                </label>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3" x-show="s.fill === 'image' || image" x-cloak>
                <span class="player-skin-image-preview" x-bind:style="image ? { backgroundImage: 'url(' + image + ')' } : {}"></span>
                <label class="btn-secondary cursor-pointer rounded-full px-4 py-2 text-xs font-medium whitespace-nowrap transition">
                    <span x-text="busy ? 'Preparando…' : (image ? 'Cambiar imagen' : 'Elegir imagen')">Elegir imagen</span>
                    <input x-ref="seekImage" type="file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" class="sr-only" x-on:change="pick($event)" aria-label="Elegir imagen para la barra">
                </label>
                <button type="button" x-show="image" x-on:click="removeImage()" class="btn-secondary rounded-full px-4 py-2 text-xs font-medium whitespace-nowrap transition">Quitar imagen</button>
            </div>
            <p class="field-error" role="alert" x-show="error" x-text="error" x-cloak></p>

            {{-- Vista previa --}}
            <div class="mt-5 rounded-2xl bg-ink/5 px-4 py-4">
                <p class="text-[11px] text-ink/50">Vista previa</p>
                <div class="seek-wrap mt-2" style="--progress: 62%">
                    <span class="seek-track" aria-hidden="true"><span class="seek-fill"></span></span>
                </div>
            </div>
        </div>

        {{-- Deslizadores --}}
        <div class="flex flex-col gap-5">
            <div>
                <div class="flex items-baseline justify-between gap-3">
                    <label for="skin-height" class="text-sm font-medium text-ink">Grosor de la barra</label>
                    <output for="skin-height" class="text-xs text-ink/60 tabular-nums" x-text="s.height + ' px'"></output>
                </div>
                <input id="skin-height" type="range" min="2" max="16" step="1" class="range range-control mt-3 w-full"
                    x-bind:value="s.height" x-bind:style="{ '--progress': percent(s.height, 2, 16) }"
                    x-on:input="set({ height: Number($event.target.value) })">
            </div>

            <div>
                <div class="flex items-baseline justify-between gap-3">
                    <label for="skin-track" class="text-sm font-medium text-ink">Opacidad de lo que falta por sonar</label>
                    <output for="skin-track" class="text-xs text-ink/60 tabular-nums" x-text="s.track + ' %'"></output>
                </div>
                <input id="skin-track" type="range" min="0" max="100" step="1" class="range range-control mt-3 w-full"
                    x-bind:value="s.track" x-bind:style="{ '--progress': s.track + '%' }"
                    x-on:input="set({ track: Number($event.target.value) })">
            </div>

            <div>
                <div class="flex items-baseline justify-between gap-3">
                    <label for="skin-glass" class="text-sm font-medium text-ink">Transparencia del reproductor</label>
                    <output for="skin-glass" class="text-xs text-ink/60 tabular-nums" x-text="s.glass === null ? 'La del tema' : s.glass + ' %'"></output>
                </div>
                <input id="skin-glass" type="range" min="0" max="100" step="1" class="range range-control mt-3 w-full"
                    x-bind:value="s.glass ?? 30" x-bind:style="{ '--progress': (s.glass ?? 30) + '%' }"
                    x-on:input="set({ glass: Number($event.target.value) })">
                <div class="mt-1 flex justify-between text-[11px] text-ink/45">
                    <span>Sólido</span>
                    <button type="button" class="underline-offset-2 hover:underline" x-show="s.glass !== null" x-on:click="set({ glass: null })">Usar la del tema</button>
                    <span>Cristal</span>
                </div>
            </div>

            <div>
                <div class="flex items-baseline justify-between gap-3">
                    <label for="skin-opacity" class="text-sm font-medium text-ink">Opacidad del reproductor</label>
                    <output for="skin-opacity" class="text-xs text-ink/60 tabular-nums" x-text="s.opacity + ' %'"></output>
                </div>
                <input id="skin-opacity" type="range" min="20" max="100" step="1" class="range range-control mt-3 w-full"
                    x-bind:value="s.opacity" x-bind:style="{ '--progress': percent(s.opacity, 20, 100) }"
                    x-on:input="set({ opacity: Number($event.target.value) })">
                <p class="mt-1 text-[11px] text-ink/45">Al pasar el ratón por encima se ve completo.</p>
            </div>
        </div>

        {{-- Minimizado y posición --}}
        <div class="border-t border-ink/10 pt-5 lg:col-span-2">
            <div class="flex flex-wrap items-center gap-x-8 gap-y-4">
                <div>
                    <p class="text-sm font-semibold text-ink">Progreso al minimizar</p>
                    <p class="mt-0.5 text-xs text-ink/60">Color del anillo y la barra del reproductor redondo. Solo se usa minimizado.</p>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <template x-for="color in swatches" :key="'mini' + color">
                            <button
                                type="button"
                                class="size-7 rounded-full border border-ink/15 transition hover:scale-110"
                                x-bind:style="{ background: color }"
                                x-bind:class="s.miniColor === color && 'ring-2 ring-ink ring-offset-2 ring-offset-paper'"
                                x-bind:aria-label="'Progreso minimizado en ' + color"
                                x-on:click="set({ miniColor: color })"
                            ></button>
                        </template>
                        <label class="relative grid size-7 cursor-pointer place-items-center overflow-hidden rounded-full border border-ink/15 text-[10px] text-ink/70" title="Otro color">
                            +
                            <input type="color" class="absolute inset-0 cursor-pointer opacity-0" x-bind:value="s.miniColor" x-on:input="set({ miniColor: $event.target.value })" aria-label="Elegir otro color para el modo minimizado">
                        </label>
                    </div>
                </div>

                <div class="ml-auto flex flex-wrap gap-2">
                    <button type="button" x-on:click="set({ layout: 'mini' })" class="btn-secondary rounded-full px-4 py-2 text-xs font-medium whitespace-nowrap transition">Minimizar ahora</button>
                    <button type="button" x-on:click="set({ layout: 'docked', position: null, miniPosition: null })" class="btn-secondary rounded-full px-4 py-2 text-xs font-medium whitespace-nowrap transition">Anclar abajo</button>
                </div>
            </div>
            <p class="mt-3 text-[11px] text-ink/45">Para moverlo, arrastra la rayita de arriba del reproductor (o el círculo cuando está minimizado). Doble clic en la rayita lo ancla otra vez abajo. Todo se guarda en este dispositivo.</p>
        </div>
    </div>
</section>
