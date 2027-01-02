<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#1F4FBF">
        <link rel="manifest" href="/manifest.json">
        <link rel="icon" type="image/png" href="/icons/icon-192.png">
        <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <script>
            // Antes de pintar, para que no parpadee: el mismo criterio que useTheme.
            (function (theme) {
                var dark = theme === 'dark' || (theme !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            })((function () { try { return localStorage.getItem('theme'); } catch (e) { return null; } })());
        </script>
        {{-- WhatsApp, Wallapop o Google no ejecutan la app: leen esto. --}}
        @php($meta = $page['props']['meta'] ?? [])
        <title inertia>{{ $meta['title'] ?? config('app.name', 'GarageOS') }}</title>
        @isset($meta['title'])
            <meta name="description" content="{{ $meta['description'] ?? '' }}">
            @isset($meta['canonical'])
                <link rel="canonical" href="{{ $meta['canonical'] }}">
            @endisset
            <meta property="og:type" content="{{ $meta['type'] ?? 'website' }}">
            <meta property="og:title" content="{{ $meta['title'] }}">
            <meta property="og:description" content="{{ $meta['description'] ?? '' }}">
            <meta property="og:image" content="{{ \App\Support\Seo::image($meta['image'] ?? null) }}">
            <meta property="og:image:width" content="{{ \App\Support\Seo::DEFAULT_IMAGE_WIDTH }}">
            <meta property="og:image:height" content="{{ \App\Support\Seo::DEFAULT_IMAGE_HEIGHT }}">
            <meta property="og:url" content="{{ $meta['canonical'] ?? url()->current() }}">
            <meta property="og:site_name" content="GarageOS">
            <meta property="og:locale" content="es_ES">
            <meta name="twitter:card" content="summary_large_image">
        @endisset
        @if (($meta['private'] ?? false) || ($meta['noindex'] ?? false))
            <meta name="robots" content="noindex">
        @endif
        @foreach (\App\Support\Seo::entities($meta) as $entity)
            <script type="application/ld+json">{!! \App\Support\Seo::json($entity) !!}</script>
        @endforeach

        <!-- Scripts -->
        @routes(\App\Support\ZiggyRoutes::current())
        @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead

    </head>
    <body class="font-sans antialiased">
        <script data-page="app" type="application/json">{!! json_encode($page) !!}</script>
        <div id="app">
            @if ($initialView = \App\Support\PublicPageContent::view($page))
                @include($initialView, ['props' => $page['props'] ?? [], 'meta' => $meta])
            @endif
        </div>
    </body>
</html>
