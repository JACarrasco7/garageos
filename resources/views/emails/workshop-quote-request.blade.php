<x-mail::message>
Hola:

Un cliente te ha pedido presupuesto en **{{ $workshop }}**:

- Trabajo: **{{ $work }}**
- Coche: {{ $vehicle }}@if ($km) · {{ number_format($km, 0, ',', '.') }} km @endif

> {{ $message }}

Entra en tu panel de taller para responder con el importe y una nota.

<x-mail::button :url="$url">
Ver el presupuesto
</x-mail::button>

@if ($unsubscribeUrl)
<x-mail::subcopy>
Si no quieres seguir recibiendo avisos de presupuestos, [date de baja aquí]({{ $unsubscribeUrl }}).
</x-mail::subcopy>
@endif

GarageOS
</x-mail::message>
