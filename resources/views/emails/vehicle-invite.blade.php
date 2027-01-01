<x-mail::message>
Hola:

**{{ $inviter }}** te invita a compartir su {{ $vehicle }} en GarageOS. Tú decides qué ves y qué puedes apuntar, y puedes salir cuando quieras.

<x-mail::button :url="$url">
Ver la invitación
</x-mail::button>

El enlace caduca el {{ $expiresAt }} y solo se puede usar una vez.

<x-mail::subcopy>
Si no quieres seguir recibiendo invitaciones por correo, [date de baja aquí]({{ $unsubscribeUrl }}).
</x-mail::subcopy>

GarageOS
</x-mail::message>
