@php($guide = $props['guide'])
<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')

    <main>
        <article class="mx-auto max-w-2xl px-4 py-8">
            <a href="{{ route('guides.index') }}" class="text-sm text-primary underline">Todas las guías</a>
            <h1 class="mt-4 text-4xl font-bold leading-tight">{{ $guide['title'] }}</h1>
            <p class="mt-3 text-lg text-muted-foreground">{{ $guide['summary'] }}</p>
            <p class="mt-2 text-sm text-muted-foreground">
                {{ $guide['published_at'] ? 'Revisada el '.\Illuminate\Support\Carbon::parse($guide['updated_at'])->format('d/m/Y') : 'Borrador: solo lo ves tú' }}
            </p>
            <div class="guide-body mt-8">
                {!! $guide['html'] !!}
            </div>
        </article>
    </main>

    @include('initial._footer')
</div>
