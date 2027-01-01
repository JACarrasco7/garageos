<header class="rounded-b-[22px] bg-night text-night-fg">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 md:px-8">
        <a href="{{ url('/') }}" class="flex min-h-11 shrink-0 items-center gap-2 text-xl font-extrabold whitespace-nowrap text-night-fg">{{ config('app.name', 'GarageOS') }}</a>
        <nav class="flex min-w-0 flex-wrap items-center gap-1 text-[15px]" aria-label="Principal">
            @if (config('features.market_enabled'))
                <a class="inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] px-3 font-semibold text-night-link hover:bg-night-track hover:text-night-fg" href="{{ route('marketplace.index') }}">Mercado</a>
            @endif
            <a class="inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] px-3 font-semibold text-night-link hover:bg-night-track hover:text-night-fg" href="{{ route('workshops.public') }}">Talleres</a>
            <a class="inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] px-3 font-semibold text-night-link hover:bg-night-track hover:text-night-fg" href="{{ route('community.index') }}">Foro</a>
            <a class="inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] px-3 font-semibold text-night-link hover:bg-night-track hover:text-night-fg" href="{{ route('guides.index') }}">Guías</a>
            @auth
                <a class="inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] bg-night-fg px-4 font-bold text-night hover:bg-night-link" href="{{ route('dashboard') }}">Mi garaje</a>
            @else
                <a class="inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] px-3 font-semibold text-night-link hover:bg-night-track hover:text-night-fg" href="{{ route('login') }}">Entrar</a>
                <a class="inline-flex min-h-11 items-center whitespace-nowrap rounded-[10px] bg-night-fg px-4 font-bold text-night hover:bg-night-link" href="{{ route('register') }}">Crear cuenta</a>
            @endauth
        </nav>
    </div>
</header>
