@php($workshop = $props['workshop'])
<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')

    <main class="mx-auto max-w-3xl space-y-8 px-4 py-8">
        <a href="{{ route('workshops.public') }}" class="block w-fit text-sm text-primary underline">Todos los talleres</a>

        <header class="space-y-2">
            <h1 class="text-4xl font-bold">{{ $workshop['name'] }}</h1>
            @php($place = collect([$workshop['address'], $workshop['city'], $workshop['province']])->filter()->join(', '))
            @if ($place)
                <p>{{ $place }}</p>
            @endif
            @if ($workshop['attribution'])
                <p class="text-sm text-muted-foreground">Datos de {{ $workshop['attribution'] }}</p>
            @endif
            <p class="flex flex-wrap gap-4">
                @if ($workshop['phone'])<a href="tel:{{ preg_replace('/\s+/', '', $workshop['phone']) }}" class="text-primary underline">{{ $workshop['phone'] }}</a>@endif
                @if ($workshop['email'])<a href="mailto:{{ $workshop['email'] }}" class="text-primary underline">{{ $workshop['email'] }}</a>@endif
                @if ($workshop['website'])<a href="{{ $workshop['website'] }}" target="_blank" rel="noopener" class="text-primary underline">{{ $workshop['website'] }}</a>@endif
            </p>
        </header>

        @if ($workshop['description'])
            <p class="whitespace-pre-line leading-relaxed">{{ $workshop['description'] }}</p>
        @endif
        @if ($workshop['opening_hours'])
            <p class="whitespace-pre-line"><strong>Horario:</strong> {{ $workshop['opening_hours'] }}</p>
        @endif
        @if (! empty($workshop['brands']))
            <p><strong>Marcas:</strong> {{ implode(', ', $workshop['brands']) }}</p>
        @endif
        @if (! empty($workshop['services']))
            <p><strong>Servicios:</strong> {{ implode(', ', $workshop['services']) }}</p>
        @endif

        <section class="space-y-4">
            <h2 class="text-xl font-semibold">Opiniones de clientes</h2>
            @if ($workshop['rating'] !== null && $workshop['reviews_count'] > 0)
                <p class="text-muted-foreground">
                    <strong class="text-foreground">{{ $workshop['rating'] }}</strong> de 5 ·
                    {{ $workshop['reviews_count'] }} {{ $workshop['reviews_count'] === 1 ? 'opinión' : 'opiniones' }}
                </p>
            @endif
            @if (empty($props['reviews']))
                <p class="text-sm text-muted-foreground">Todavía no tiene opiniones.</p>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($props['reviews'] as $review)
                        <li class="space-y-1 py-4">
                            <p class="text-sm text-muted-foreground">
                                <strong class="text-foreground">{{ $review['author'] }}</strong>
                                · {{ \Illuminate\Support\Carbon::parse($review['date'])->format('d/m/Y') }}
                                · {{ $review['rating'] }} de 5
                                @if ($review['work_type']) · {{ \App\Modules\Maintenance\Models\MaintenanceEntry::TYPES[$review['work_type']] ?? $review['work_type'] }}@endif
                                @if ($review['is_client']) · Cliente confirmado @endif
                            </p>
                            @if ($review['comment'])
                                <p class="whitespace-pre-line break-words">{{ $review['comment'] }}</p>
                            @endif
                            @if ($review['reply'])
                                <p class="border-l-2 border-border pl-3 text-sm text-muted-foreground">Respuesta del taller: {{ $review['reply'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </main>

    @include('initial._footer')
</div>
