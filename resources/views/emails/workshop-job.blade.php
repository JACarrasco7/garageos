<x-mail::message>
Hola:

Un cliente ha apuntado este trabajo en **{{ $workshop }}** y te pide que lo confirmes:

- Trabajo: **{{ $title }}**
- Coche: {{ $vehicle }}
- Fecha: {{ $date }}@if ($km) · {{ number_format($km, 0, ',', '.') }} km @endif

@if ($quickAccess)
Con este enlace puedes confirmarlo sin crear cuenta. Es personal y caduca en unos días:
@else
Entra en tu panel de taller para confirmarlo o decir que no es tuyo:
@endif

<x-mail::button :url="$url">
Ver y confirmar
</x-mail::button>

GarageOS
</x-mail::message>
