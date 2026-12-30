<header class="mx-auto flex max-w-6xl items-center justify-between px-4 py-5">
    <a href="{{ url('/') }}" class="flex items-center gap-2 text-lg font-bold">{{ config('app.name', 'GarageOS') }}</a>
    <nav class="flex items-center gap-2 text-sm">
        <a class="px-3 py-2 underline-offset-4 hover:underline" href="{{ route('workshops.public') }}">Talleres</a>
        <a class="px-3 py-2 underline-offset-4 hover:underline" href="{{ route('community.index') }}">Foro</a>
        <a class="px-3 py-2 underline-offset-4 hover:underline" href="{{ route('guides.index') }}">Guías</a>
        <a class="px-3 py-2 underline-offset-4 hover:underline" href="{{ route('login') }}">Entrar</a>
        <a class="rounded-md bg-primary px-4 py-2 font-medium text-primary-foreground" href="{{ route('register') }}">Crear cuenta</a>
    </nav>
</header>
