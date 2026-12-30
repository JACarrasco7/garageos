<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')

    <main class="mx-auto max-w-4xl px-4 py-8">
        <h1 class="mb-6 text-2xl font-semibold text-foreground">Foro</h1>

        <form class="mb-6 flex flex-wrap items-end gap-2" action="{{ route('community.index') }}" method="get">
            <label class="min-w-56 flex-1 space-y-1 text-sm" for="forum-search">
                <span>Buscar</span>
                <input id="forum-search" name="search" type="search" maxlength="100" value="{{ $props['filters']['search'] ?? '' }}"
                    class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm" placeholder="testigo motor, correa, Golf…">
            </label>
            <button type="submit" class="h-10 rounded-md border border-input px-4 text-sm font-medium">Buscar</button>
            <a href="{{ route('community.create') }}" class="h-10 rounded-md bg-primary px-4 text-sm font-medium leading-10 text-primary-foreground">Abrir un tema</a>
        </form>

        <div class="rounded-xl border border-border bg-card p-5">
            @if (empty($props['topics']['data']))
                <p class="py-10 text-center text-muted-foreground">
                    No hay temas aquí todavía. Pregunta lo que necesites o cuenta algo de tu coche.
                </p>
                <p class="text-center">
                    <a href="{{ route('community.create') }}" class="text-primary underline">Abrir el primer tema</a>
                </p>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($props['topics']['data'] as $topic)
                        <li>
                            <a href="{{ route('community.show', $topic['slug']) }}" class="flex items-start justify-between gap-4 py-4">
                                <span class="min-w-0">
                                    <span class="block font-medium break-words text-foreground">
                                        {{ $topic['title'] }}
                                        @if ($topic['solved'])<span class="ml-2 text-sm text-muted-foreground">Resuelto</span>@endif
                                    </span>
                                    <span class="block text-sm text-muted-foreground">
                                        {{ $props['categories'][$topic['category']] ?? $topic['category'] }}
                                        @if ($topic['brand']) · {{ $topic['brand'] }} {{ $topic['model'] }}@endif
                                        · {{ $topic['author'] }}
                                    </span>
                                </span>
                                <span class="shrink-0 text-right text-sm text-muted-foreground">
                                    <span class="block">{{ $topic['replies_count'] }} {{ $topic['replies_count'] === 1 ? 'respuesta' : 'respuestas' }}</span>
                                    <span class="block">{{ \Illuminate\Support\Carbon::parse($topic['last_activity_at'])->format('d/m/Y') }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if (! empty($props['topics']['prev_page_url']) || ! empty($props['topics']['next_page_url']))
            <nav class="mt-6 flex justify-between text-sm">
                @if (! empty($props['topics']['prev_page_url']))
                    <a class="underline" href="{{ $props['topics']['prev_page_url'] }}">Más nuevos</a>
                @endif
                @if (! empty($props['topics']['next_page_url']))
                    <a class="ml-auto underline" href="{{ $props['topics']['next_page_url'] }}">Más antiguos</a>
                @endif
            </nav>
        @endif
    </main>

    @include('initial._footer')
</div>
