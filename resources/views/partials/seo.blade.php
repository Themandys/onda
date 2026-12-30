{{-- Descripción, URL canónica y datos estructurados para buscadores y agentes de IA. --}}
@php
    $siteUrl = url('/');
    $description = $description ?? 'Onda es un reproductor de música en la web: busca canciones, arma tus listas, guarda tus favoritas y escucha sin internet.';
@endphp
<meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ url()->current() }}">
<link rel="alternate" type="text/markdown" href="{{ url('/llms.txt') }}" title="Onda para agentes de IA">

@if ($structuredData ?? false)
    @php
        $graph = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => $siteUrl.'#organization',
                    'name' => config('app.name'),
                    'url' => $siteUrl,
                    'logo' => asset('favicon.svg'),
                    'sameAs' => ['https://github.com/Themandys/onda'],
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => $siteUrl.'#website',
                    'name' => config('app.name'),
                    'url' => $siteUrl,
                    'inLanguage' => 'es',
                    'publisher' => ['@id' => $siteUrl.'#organization'],
                ],
                [
                    '@type' => 'WebApplication',
                    'name' => config('app.name'),
                    'url' => $siteUrl,
                    'applicationCategory' => 'MusicApplication',
                    'operatingSystem' => 'Web',
                    'isAccessibleForFree' => true,
                    'inLanguage' => 'es',
                    'description' => $description,
                    'publisher' => ['@id' => $siteUrl.'#organization'],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
