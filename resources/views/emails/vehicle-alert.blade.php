<x-mail::message>
{{ $body }}

<x-mail::button :url="$url">
Ver el aviso
</x-mail::button>

Cuando lo hayas hecho, márcalo en la app y te avisaremos del siguiente. En esa misma pantalla puedes cambiar o desactivar este aviso.

<x-mail::subcopy>
Si no quieres seguir recibiendo estos correos, [date de baja aquí]({{ $unsubscribeUrl }}).
</x-mail::subcopy>

GarageOS
</x-mail::message>
