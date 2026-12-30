<?php

namespace App\Support;

/**
 * Contenido semántico que se pinta en Blade dentro de #app para que los buscadores lo lean sin JavaScript.
 * Vue lo sustituye al montar con los mismos datos.
 */
final class PublicPageContent
{
    private const VIEWS = [
        'Welcome' => 'initial.welcome',
        'Community/Index' => 'initial.community-index',
        'Community/Show' => 'initial.community-show',
        'Guides/Index' => 'initial.guides-index',
        'Guides/Show' => 'initial.guides-show',
        'Models/Show' => 'initial.models-show',
        'Workshop/Index' => 'initial.workshops-index',
        'Workshop/Show' => 'initial.workshops-show',
    ];

    /**
     * Solo para visitantes sin sesión: con sesión se pinta la app privada.
     *
     * @param  array<string, mixed>  $page
     */
    public static function view(array $page): ?string
    {
        if (! empty($page['props']['auth']['user'])) {
            return null;
        }

        return self::VIEWS[$page['component'] ?? ''] ?? null;
    }
}
