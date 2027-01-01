<x-mail::message>
Hola:

**{{ $sender }}** te ha escrito en GarageOS:

> {{ $preview }}

<x-mail::button :url="$url">
Ver la conversación
</x-mail::button>

<x-mail::subcopy>
Si no quieres seguir recibiendo avisos de mensajes nuevos, [date de baja aquí]({{ $unsubscribeUrl }}).
</x-mail::subcopy>

GarageOS
</x-mail::message>
