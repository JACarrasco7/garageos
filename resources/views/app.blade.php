<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0a3a2f">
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
            <meta name="description" content="{{ $meta['description'] }}">
            <meta property="og:title" content="{{ $meta['title'] }}">
            <meta property="og:description" content="{{ $meta['description'] }}">
            <meta property="og:image" content="{{ $meta['image'] ?? asset('icons/icon-512.png') }}">
            <meta property="og:url" content="{{ url()->current() }}">
            <meta property="og:site_name" content="GarageOS">
            <meta property="og:locale" content="es_ES">
        @endisset
        @if ($meta['private'] ?? false)
            <meta name="robots" content="noindex">
        @endif

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead

        <!-- Liquid Glass SVG filter (refracción real para .liquid-glass) -->
        <svg style="position:absolute;width:0;height:0;pointer-events:none" aria-hidden="true" focusable="false">
            <defs>
                <filter id="liquid-glass" x="-10%" y="-10%" width="120%" height="120%">
                    <feTurbulence type="fractalNoise" baseFrequency="0.012 0.018" numOctaves="2" seed="3" />
                    <feDisplacementMap in="SourceGraphic" scale="6" />
                    <feGaussianBlur stdDeviation="0.4" />
                </filter>
            </defs>
        </svg>
    </head>
    <body class="font-sans antialiased bg-motorspace">
        @inertia
    </body>
</html>
