<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')

    <main class="mx-auto max-w-6xl space-y-6 px-4 py-8">
        <div class="space-y-1">
            <h1 class="text-3xl font-bold">Talleres</h1>
            <p class="text-muted-foreground">Pueden confirmar en tu historial los trabajos que te hacen.</p>
        </div>

        <form class="space-y-3 rounded-xl border border-border bg-card p-4" action="{{ route('workshops.public') }}" method="get">
            <label class="block space-y-1 text-sm" for="workshop-search">
                <span>Nombre, ciudad o provincia</span>
                <input id="workshop-search" name="search" type="search" maxlength="100" value="{{ $props['filters']['search'] ?? '' }}"
                    class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
            </label>
            <button type="submit" class="h-10 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground">Buscar</button>
        </form>

        @if (empty($props['workshops']['data']))
            <div class="space-y-3 py-8">
                <p class="text-muted-foreground">
                    {{ ! empty($props['filters']['search']) ? 'No hay talleres con esos filtros. Prueba a quitar alguno.' : 'Todavía no hay talleres aquí.' }}
                </p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('workshops.public') }}" class="rounded-md border border-input px-4 py-2 text-sm font-medium">Ver todos los talleres</a>
                    <a href="{{ route('community.index') }}" class="rounded-md border border-input px-4 py-2 text-sm font-medium">Preguntar en el foro</a>
                </div>
            </div>
        @else
            <ul class="divide-y divide-border">
                @foreach ($props['workshops']['data'] as $workshop)
                    <li>
                        <a href="{{ route('workshops.public.show', $workshop['id']) }}" class="flex justify-between gap-4 py-5">
                            <span>
                                <span class="block text-lg font-semibold">{{ $workshop['name'] }}</span>
                                <span class="text-muted-foreground">{{ collect([$workshop['city'], $workshop['province']])->filter()->join(', ') }}</span>
                                @if ($workshop['attribution'])
                                    <span class="block text-xs text-muted-foreground">Datos de {{ $workshop['attribution'] }}</span>
                                @endif
                            </span>
                            <span class="shrink-0 text-right text-muted-foreground">
                                @if ($workshop['rating'] !== null)
                                    <strong class="text-foreground">{{ $workshop['rating'] }}</strong> de 5
                                    <span class="block text-sm">{{ $workshop['reviews_count'] }} {{ $workshop['reviews_count'] === 1 ? 'opinión' : 'opiniones' }}</span>
                                @else
                                    Sin opiniones
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if (! empty($props['workshops']['prev_page_url']) || ! empty($props['workshops']['next_page_url']))
            <nav class="flex justify-between text-sm">
                @if (! empty($props['workshops']['prev_page_url']))
                    <a class="underline" href="{{ $props['workshops']['prev_page_url'] }}">Anteriores</a>
                @endif
                @if (! empty($props['workshops']['next_page_url']))
                    <a class="ml-auto underline" href="{{ $props['workshops']['next_page_url'] }}">Siguientes</a>
                @endif
            </nav>
        @endif

        <p class="border-t border-border pt-6">
            ¿Tienes un taller?
            <a href="{{ route('workshops.mine') }}" class="text-primary underline">Date de alta</a>
        </p>
    </main>

    @include('initial._footer')
</div>
