<header class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-5">
    <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-2 text-lg font-bold whitespace-nowrap">{{ config('app.name', 'GarageOS') }}</a>
    <nav class="flex min-w-0 flex-wrap items-center gap-2 text-sm">
        @if (config('features.market_enabled'))
            <a class="inline-flex min-h-11 items-center px-3 underline-offset-4 hover:underline" href="{{ route('marketplace.index') }}">Mercado</a>
        @endif
        <a class="inline-flex min-h-11 items-center px-3 underline-offset-4 hover:underline" href="{{ route('workshops.public') }}">Talleres</a>
        <a class="inline-flex min-h-11 items-center px-3 underline-offset-4 hover:underline" href="{{ route('community.index') }}">Foro</a>
        <a class="inline-flex min-h-11 items-center px-3 underline-offset-4 hover:underline" href="{{ route('guides.index') }}">Guías</a>
        @auth
            <a class="inline-flex min-h-11 items-center rounded-md bg-primary px-4 font-medium text-primary-foreground" href="{{ route('dashboard') }}">Mi garaje</a>
        @else
            <a class="inline-flex min-h-11 items-center px-3 underline-offset-4 hover:underline" href="{{ route('login') }}">Entrar</a>
            <a class="inline-flex min-h-11 items-center rounded-md bg-primary px-4 font-medium text-primary-foreground" href="{{ route('register') }}">Crear cuenta</a>
        @endauth
    </nav>
</header>
