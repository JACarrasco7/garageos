<footer class="mt-16 border-t border-border">
    <div class="mx-auto flex max-w-6xl flex-wrap gap-x-6 gap-y-2 px-4 py-6 text-sm text-muted-foreground">
        <span>{{ config('app.name', 'GarageOS') }}</span>
        <a href="{{ route('guides.index') }}" class="underline">Guías</a>
        <a href="{{ route('community.index') }}" class="underline">Foro</a>
        <a href="{{ route('workshops.public') }}" class="underline">Talleres</a>
        <a href="{{ route('privacy') }}" class="underline">Privacidad</a>
        <a href="{{ route('terms') }}" class="underline">Condiciones</a>
    </div>
</footer>
