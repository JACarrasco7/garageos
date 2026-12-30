<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')

    <main class="mx-auto max-w-3xl px-4 py-8">
        <h1 class="mb-8 text-4xl font-bold">Guías</h1>

        @if (empty($props['guides']))
            <p class="text-muted-foreground">Estamos preparando las primeras. Mientras tanto, puedes preguntar en el foro.</p>
            <p class="mt-4">
                <a href="{{ route('community.index') }}" class="inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Ir al foro</a>
            </p>
        @else
            <ul class="divide-y divide-border">
                @foreach ($props['guides'] as $guide)
                    <li>
                        <a href="{{ route('guides.show', $guide['slug']) }}" class="block py-6">
                            <h2 class="text-xl font-semibold">{{ $guide['title'] }}</h2>
                            <p class="mt-1 text-muted-foreground">{{ $guide['summary'] }}</p>
                            <p class="mt-2 text-sm text-muted-foreground">
                                {{ $guide['published_at'] ? \Illuminate\Support\Carbon::parse($guide['published_at'])->format('d/m/Y') : 'Borrador: solo lo ves tú' }}
                            </p>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </main>

    @include('initial._footer')
</div>
