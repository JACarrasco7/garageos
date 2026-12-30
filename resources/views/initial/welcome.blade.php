<div class="min-h-screen bg-background text-foreground">
    @include('initial._header')

    <main>
        <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-12 lg:grid-cols-2 lg:py-20">
            <div class="space-y-6">
                <h1 class="text-4xl font-bold leading-tight sm:text-5xl">{{ $props['headline'] }}</h1>
                <p class="max-w-prose text-lg text-muted-foreground">
                    Para quien quiere llevar al día su coche y demostrar lo que se le ha hecho al venderlo.
                    Guarda cada revisión con su factura y comparte un enlace cuando haga falta.
                </p>
                <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-md bg-primary px-6 py-3 text-base font-medium text-primary-foreground">
                    Añadir mi coche
                </a>
                <p class="text-sm text-muted-foreground">{{ $props['privacy'] }}</p>
            </div>

            <figure class="rounded-2xl bg-primary p-3 shadow-xl" aria-label="Ejemplo de historial">
                <div class="space-y-5 rounded-xl bg-card p-6">
                    <div>
                        <p class="text-xl font-semibold">Seat León 1.4 TSI</p>
                        <p class="mt-2 text-sm text-muted-foreground">Ejemplo · 1234 BCD · Del 2016, con ITV hasta mayo de 2028</p>
                    </div>
                    <ol class="space-y-4">
                        @foreach ($props['example'] as $item)
                            <li class="flex items-center gap-4">
                                <span class="flex flex-col items-center rounded-lg border border-border px-3 py-2 text-sm">
                                    <span class="font-semibold">{{ \Illuminate\Support\Carbon::parse($item['date'])->format('d/m/Y') }}</span>
                                    <span class="text-muted-foreground">{{ number_format($item['km'], 0, ',', '.') }} km</span>
                                </span>
                                <span>
                                    <span class="block font-medium">{{ $item['title'] }}</span>
                                    <span class="block text-sm text-primary">Con factura</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </div>
                <figcaption class="px-3 pb-1 pt-3 text-sm text-primary-foreground">Ejemplo: así ve el comprador el historial</figcaption>
            </figure>
        </section>

        <section class="border-y border-border bg-card">
            <ol class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3">
                @foreach ($props['steps'] as $index => $step)
                    <li class="flex gap-4">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground">{{ $index + 1 }}</span>
                        <div>
                            <p class="text-lg font-semibold">{{ $step['title'] }}</p>
                            <p class="text-muted-foreground">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-16">
            <h2 class="mb-8 text-2xl font-bold">Y mientras tanto, te lleva el coche al día</h2>
            <dl class="grid gap-x-12 gap-y-8 sm:grid-cols-2">
                @foreach ($props['features'] as $feature)
                    <div>
                        <dt class="font-semibold">{{ $feature['title'] }}</dt>
                        <dd class="text-muted-foreground">{{ $feature['text'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="border-t border-border" aria-labelledby="faq">
            <div class="mx-auto max-w-3xl px-4 py-16">
                <h2 id="faq" class="mb-8 text-2xl font-bold">Preguntas frecuentes</h2>
                <div class="space-y-3">
                    @foreach ($props['faqs'] as $faq)
                        <details class="rounded-xl border border-border bg-card p-4">
                            <summary class="cursor-pointer font-medium">{{ $faq['question'] }}</summary>
                            <p class="mt-3 text-muted-foreground">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    @include('initial._footer')
</div>
