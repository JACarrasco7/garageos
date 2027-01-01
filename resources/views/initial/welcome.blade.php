<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')
    @php($car = $props['exampleVehicle'])

    <main>
        <section class="page-wrap grid items-center gap-10 py-8 lg:grid-cols-2 lg:gap-14 lg:py-14">
            <div class="space-y-6">
                <h1 class="break-words text-[34px] font-extrabold leading-tight sm:text-5xl">{{ $props['headline'] }}</h1>
                <p class="max-w-prose text-lg text-muted-foreground">
                    Para quien quiere llevar al día su coche y demostrar lo que se le ha hecho al venderlo.
                    Guarda cada revisión con su factura y comparte un enlace cuando haga falta.
                </p>
                <div class="max-w-sm space-y-3">
                    <a href="{{ route('register') }}" class="inline-flex min-h-14 w-full items-center justify-center rounded-[10px] bg-primary px-5 text-lg font-bold text-primary-foreground">
                        Añadir mi coche
                    </a>
                    <p class="text-sm text-muted-foreground">{{ $props['privacy'] }}</p>
                </div>
            </div>

            <figure class="mx-auto w-full max-w-[390px]" aria-label="Ejemplo de ficha del coche">
                <div class="rounded-[30px] border-[6px] border-rule bg-card p-1.5 shadow-xl">
                    <div class="overflow-hidden rounded-[22px] bg-background">
                        <header class="rounded-b-[22px] bg-night px-4 pb-4 pt-3 text-night-fg">
                            <p class="break-words text-[30px] font-extrabold leading-tight text-night-fg">{{ $car['brand'] }} {{ $car['model'] }}</p>
                            <p class="mt-1 flex flex-wrap items-center gap-2 text-base font-medium text-night-muted">
                                <span class="rounded-[5px] border border-rule bg-card px-2 py-1 text-sm font-semibold tracking-wide text-foreground">{{ $car['plate'] }}</span>
                                <span class="rounded-full bg-secondary px-2 py-0.5 text-xs font-bold text-secondary-foreground">Ejemplo</span>
                            </p>
                            <p class="mt-4 text-center text-sm text-night-muted">Kilómetros</p>
                            <p class="text-center text-[44px] font-extrabold leading-none tabular-nums">{{ number_format($car['km'], 0, ',', '.') }}</p>
                        </header>
                        <div class="space-y-3 p-4">
                            <div class="flex items-center justify-between gap-3 rounded-[10px] bg-itv px-4 py-3 text-itv-fg">
                                <div>
                                    <p class="text-sm font-extrabold uppercase tracking-wide">ITV</p>
                                    <p class="mt-0.5 text-[15px] font-semibold">Fecha límite: {{ \Illuminate\Support\Carbon::parse($car['itv_date'])->format('d/m/Y') }}</p>
                                </div>
                                <p class="shrink-0 text-right text-[28px] font-extrabold leading-none">{{ $car['itv_days'] }}<span class="ml-1 text-sm font-bold">días</span></p>
                            </div>
                            <h3 class="text-[17px] font-bold">Últimos trabajos</h3>
                            <ol class="rounded-[10px] border border-border bg-card p-4">
                                @foreach ($props['example'] as $item)
                                    <li class="flex items-start justify-between gap-3 border-t border-rule-soft py-3 first:border-t-2 first:border-rule first:pt-0">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[17px] font-bold leading-snug text-foreground">{{ $item['title'] }}</span>
                                            <span class="mt-0.5 block text-[15px] text-muted-foreground">
                                                <span class="font-bold text-link">km {{ number_format($item['km'], 0, ',', '.') }}</span>,
                                                {{ \Illuminate\Support\Carbon::parse($item['date'])->format('d/m/Y') }}, con factura
                                            </span>
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                            <p class="text-center text-sm font-medium text-muted-foreground">Ejemplo con datos inventados: matrícula 0000 XXX.</p>
                        </div>
                    </div>
                </div>
                <figcaption class="mt-3 text-center text-sm text-muted-foreground">Así ve el comprador el historial con el enlace.</figcaption>
            </figure>
        </section>

        <section class="border-y border-border bg-card">
            <ol class="page-wrap grid gap-6 py-10 md:grid-cols-3">
                @foreach ($props['steps'] as $index => $step)
                    <li class="flex gap-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[10px] bg-accent text-[17px] font-bold text-primary">{{ $index + 1 }}</span>
                        <div>
                            <p class="text-[17px] font-bold">{{ $step['title'] }}</p>
                            <p class="mt-1 text-[15px] text-muted-foreground">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="page-wrap py-12">
            <h2 class="mb-8 text-2xl font-bold">Y mientras tanto, te lleva el coche al día</h2>
            <dl class="grid gap-x-12 gap-y-8 sm:grid-cols-2">
                @foreach ($props['features'] as $feature)
                    <div>
                        <dt class="text-[17px] font-bold">{{ $feature['title'] }}</dt>
                        <dd class="mt-1 text-[15px] text-muted-foreground">{{ $feature['text'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="border-t border-border" aria-labelledby="faq">
            <div class="mx-auto max-w-3xl px-4 py-12">
                <h2 id="faq" class="mb-8 text-2xl font-bold">Preguntas frecuentes</h2>
                <div class="space-y-3">
                    @foreach ($props['faqs'] as $faq)
                        <details class="rounded-[10px] border border-border bg-card p-4">
                            <summary class="min-h-11 cursor-pointer content-center text-[17px] font-bold">{{ $faq['question'] }}</summary>
                            <p class="mt-2 text-[15px] text-muted-foreground">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    @include('initial._footer')
</div>
