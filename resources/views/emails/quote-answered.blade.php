<x-mail::message>
Hola:

**{{ $workshop }}** ha respondido al presupuesto de tu {{ $vehicle }}:

- Importe: **{{ $amount }}**
@if ($note)
- Nota: {{ $note }}
@endif
@if ($validUntil)
- Válido hasta: **{{ $validUntil }}**
@endif

<x-mail::button :url="$url">
Ver mis presupuestos
</x-mail::button>

<x-mail::subcopy>
Si no quieres seguir recibiendo avisos de presupuestos, [date de baja aquí]({{ $unsubscribeUrl }}).
</x-mail::subcopy>

GarageOS
</x-mail::message>
