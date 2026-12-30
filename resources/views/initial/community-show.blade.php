@php
    $topic = $props['topic'];
    $replies = $props['replies']['data'] ?? [];
@endphp
<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')

    <main class="mx-auto max-w-3xl space-y-6 px-4 py-8">
        <a href="{{ route('community.index') }}" class="inline-flex text-sm text-primary underline">Todos los temas</a>

        <article class="space-y-4 rounded-xl border border-border bg-card p-5">
            <h1 class="break-words text-2xl font-semibold text-foreground">{{ $topic['title'] }}</h1>
            <p class="text-sm text-muted-foreground">
                {{ $topic['author'] }} · {{ \Illuminate\Support\Carbon::parse($topic['created_at'])->format('d/m/Y') }}
                @if ($topic['brand']) · {{ $topic['brand'] }} {{ $topic['model'] }}@endif
                @if ($topic['engine']) · {{ $topic['engine'] }}@endif
                @if ($topic['km'] !== null) · {{ number_format($topic['km'], 0, ',', '.') }} km @endif
            </p>
            <p class="whitespace-pre-line break-words leading-relaxed">{{ $topic['body'] }}</p>
            @if (! empty($topic['photos']))
                <ul class="flex flex-wrap gap-2">
                    @foreach ($topic['photos'] as $photo)
                        <li><img src="{{ $photo['url'] }}" alt="Foto de {{ $topic['title'] }}" loading="lazy" width="240" height="180" class="h-32 w-auto rounded-md object-cover"></li>
                    @endforeach
                </ul>
            @endif
        </article>

        @if (! empty($props['solution']))
            <section class="space-y-2 rounded-xl border-2 border-primary bg-card p-5">
                <h2 class="font-semibold">Esto lo solucionó</h2>
                <p class="text-sm text-muted-foreground">
                    {{ $props['solution']['author'] }} · {{ \Illuminate\Support\Carbon::parse($props['solution']['created_at'])->format('d/m/Y') }}
                </p>
                <p class="whitespace-pre-line break-words leading-relaxed">{{ $props['solution']['body'] }}</p>
            </section>
        @endif

        <section class="space-y-2 rounded-xl border border-border bg-card p-5">
            <h2 class="font-semibold">{{ $topic['replies_count'] }} {{ $topic['replies_count'] === 1 ? 'respuesta' : 'respuestas' }}</h2>
            @if (empty($replies))
                <p class="text-sm text-muted-foreground">Todavía no hay respuestas.</p>
            @else
                <ol class="divide-y divide-border">
                    @foreach ($replies as $reply)
                        @continue($reply['hidden'])
                        <li class="space-y-2 py-4">
                            <p class="text-sm text-muted-foreground">
                                <strong class="text-foreground">{{ $reply['author'] }}</strong>
                                · {{ \Illuminate\Support\Carbon::parse($reply['created_at'])->format('d/m/Y') }}
                                @if ($reply['solution']) · <span>{{ 'Esto lo solucionó' }}</span>@endif
                            </p>
                            <p class="whitespace-pre-line break-words leading-relaxed">{{ $reply['body'] }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <p class="rounded-xl border border-border bg-card p-5 text-sm text-muted-foreground">
            Entra con tu cuenta para responder a este tema.
            <a href="{{ route('community.enter', $topic['slug']) }}" class="text-primary underline">Entrar para responder</a>
        </p>
    </main>

    @include('initial._footer')
</div>
