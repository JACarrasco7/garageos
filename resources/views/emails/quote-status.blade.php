<x-mail::message>
Hola:

**{{ $headline }}**

- Trabajo: {{ $work }}
- Coche: {{ $vehicle }}

@if ($summary)
{{ $summary }}
@endif

<x-mail::button :url="$url">
{{ $buttonLabel }}
</x-mail::button>

<x-mail::subcopy>
Si no quieres seguir recibiendo avisos de presupuestos, [date de baja aquí]({{ $unsubscribeUrl }}).
</x-mail::subcopy>

GarageOS
</x-mail::message>
