@php
    $start = $props['start'];
    $pages = [
        'topics' => ['title' => 'Temas del foro', 'empty' => 'Todavía no hay temas de este modelo.'],
        'cars' => ['title' => 'Coches del club', 'empty' => 'Todavía no hay coches de este modelo en el club.'],
        'guides' => ['title' => 'Guías', 'empty' => 'Todavía no hay guías que hablen de este modelo.'],
        'workshops' => ['title' => 'Talleres', 'empty' => 'Todavía no hay talleres con trabajos confirmados de este modelo.'],
    ];
@endphp
<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')

    <main class="mx-auto max-w-4xl space-y-6 px-4 py-8">
        <header class="space-y-2">
            <h1 class="text-3xl font-bold">{{ $props['brand'] }} {{ $props['model'] }}</h1>
            <p class="text-muted-foreground">Temas del foro, coches del club, guías y talleres de {{ $props['brand'] }} {{ $props['model'] }}.</p>
        </header>

        <section class="rounded-xl border border-border bg-card p-5">
            <h2 class="mb-3 text-lg font-semibold">Temas del foro</h2>
            @if (empty($props['topics']['data']))
                <p class="text-sm text-muted-foreground">{{ $pages['topics']['empty'] }}</p>
                <a href="{{ $start['topics']['href'] }}" class="mt-3 inline-flex rounded-md bg-primary px-3 py-1.5 text-sm text-primary-foreground">{{ $start['topics']['label'] }}</a>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($props['topics']['data'] as $topic)
                        <li>
                            <a href="{{ route('community.show', $topic['slug']) }}" class="flex items-start justify-between gap-4 py-3">
                                <span class="min-w-0">
                                    <span class="block font-medium text-foreground">{{ $topic['title'] }}@if ($topic['solved']) · Resuelto @endif</span>
                                    <span class="block text-sm text-muted-foreground">{{ $props['categories'][$topic['category']] ?? $topic['category'] }} · {{ $topic['author'] }}</span>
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
        </section>

        <section class="rounded-xl border border-border bg-card p-5">
            <h2 class="mb-3 text-lg font-semibold">Coches del club</h2>
            @if (empty($props['cars']['data']))
                <p class="text-sm text-muted-foreground">{{ $pages['cars']['empty'] }}</p>
                <a href="{{ $start['cars']['href'] }}" class="mt-3 inline-flex rounded-md bg-primary px-3 py-1.5 text-sm text-primary-foreground">{{ $start['cars']['label'] }}</a>
            @else
                <ul class="grid gap-4 sm:grid-cols-2">
                    @foreach ($props['cars']['data'] as $car)
                        <li>
                            <a href="{{ route('club.show', $car['id']) }}" class="block overflow-hidden rounded-xl border border-border">
                                @if ($car['photo'])
                                    <img src="{{ $car['photo'] }}" alt="{{ $car['name'] }}" loading="lazy" width="600" height="400" class="aspect-[3/2] w-full object-cover">
                                @endif
                                <span class="block space-y-1 p-3">
                                    <span class="block font-medium text-foreground">{{ $car['name'] }}</span>
                                    <span class="block text-sm text-muted-foreground">{{ $car['year'] }} · {{ $car['author'] }}</span>
                                    <span class="block text-sm text-muted-foreground">{{ $car['likes'] }} me gusta</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-xl border border-border bg-card p-5">
            <h2 class="mb-3 text-lg font-semibold">Guías</h2>
            @if (empty($props['guides']['data']))
                <p class="text-sm text-muted-foreground">{{ $pages['guides']['empty'] }}</p>
                <a href="{{ $start['guides']['href'] }}" class="mt-3 inline-flex rounded-md bg-primary px-3 py-1.5 text-sm text-primary-foreground">{{ $start['guides']['label'] }}</a>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($props['guides']['data'] as $guide)
                        <li class="py-3">
                            <a href="{{ route('guides.show', $guide['slug']) }}" class="block space-y-1">
                                <span class="block font-medium text-foreground">{{ $guide['title'] }}</span>
                                <span class="block text-sm text-muted-foreground">{{ $guide['summary'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-xl border border-border bg-card p-5">
            <h2 class="mb-3 text-lg font-semibold">Talleres</h2>
            @if (empty($props['workshops']['data']))
                <p class="text-sm text-muted-foreground">{{ $pages['workshops']['empty'] }}</p>
                <a href="{{ $start['workshops']['href'] }}" class="mt-3 inline-flex rounded-md bg-primary px-3 py-1.5 text-sm text-primary-foreground">{{ $start['workshops']['label'] }}</a>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($props['workshops']['data'] as $workshop)
                        <li>
                            <a href="{{ route('workshops.public.show', $workshop['id']) }}" class="flex items-start justify-between gap-4 py-3">
                                <span class="min-w-0">
                                    <span class="block font-medium text-foreground">{{ $workshop['name'] }}</span>
                                    <span class="block text-sm text-muted-foreground">{{ collect([$workshop['city'], $workshop['province']])->filter()->join(' · ') }}</span>
                                </span>
                                <span class="shrink-0 text-right text-sm text-muted-foreground">
                                    <span class="block">{{ $workshop['rating'] === null ? 'Sin valorar' : $workshop['rating'].' / 5 ('.$workshop['reviews_count'].')' }}</span>
                                    <span class="block">{{ $workshop['jobs'] }} {{ $workshop['jobs'] === 1 ? 'trabajo' : 'trabajos' }} de este modelo</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </main>

    @include('initial._footer')
</div>
