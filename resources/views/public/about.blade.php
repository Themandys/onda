<x-layouts::auth title="Acerca de">
    <article class="glass rounded-3xl p-6 text-sm leading-relaxed text-ink/80">
        <h1 class="text-xl font-semibold tracking-tight text-ink">Acerca de Onda</h1>
        <p class="mt-3">Onda es un reproductor de música en la web. Buscas canciones y artistas, armas tus listas, marcas tus favoritas y ves un resumen de lo que más escuchas.</p>
        <p class="mt-3">La música suena en el reproductor oficial de YouTube dentro de la página. También puedes subir tus propios archivos de audio y guardarlos para escuchar sin internet.</p>
        <p class="mt-3">Onda es un proyecto personal y gratuito. El código está en <a href="https://github.com/Themandys/onda" class="font-medium text-ink underline underline-offset-4" rel="noopener">GitHub</a>.</p>
        <p class="mt-5"><a href="{{ route('register') }}" class="font-medium text-ink underline underline-offset-4" wire:navigate>Crear una cuenta</a> · <a href="{{ route('login') }}" class="font-medium text-ink underline underline-offset-4" wire:navigate>Iniciar sesión</a></p>
    </article>
</x-layouts::auth>
