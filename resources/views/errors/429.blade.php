@include('errors.page', [
    'code' => 429,
    'title' => 'Demasiados intentos',
    'message' => 'Has hecho demasiadas peticiones seguidas. Espera un momento y vuelve a intentarlo.',
])