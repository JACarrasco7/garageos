<?php

use Illuminate\Support\Facades\File;

function disenoRestoPaginas(): array
{
    return [
        'Community/Activity.vue',
        'Community/Form.vue',
        'Community/Index.vue',
        'Community/Reports.vue',
        'Community/Search.vue',
        'Community/Show.vue',
        'Club/Form.vue',
        'Club/Index.vue',
        'Club/Show.vue',
        'Trips/MeetupForm.vue',
        'Trips/MeetupShow.vue',
        'Trips/Meetups.vue',
        'Trips/RouteForm.vue',
        'Trips/RouteShow.vue',
        'Trips/Routes.vue',
        'Providers/Create.vue',
        'Providers/Edit.vue',
        'Providers/Index.vue',
        'Providers/Show.vue',
        'Workshop/Index.vue',
        'Workshop/Mine.vue',
        'Workshop/QuickAccess.vue',
        'Alerts/Index.vue',
        'Documents/Index.vue',
        'Messaging/Index.vue',
        'Messaging/Show.vue',
        'Expenses/Index.vue',
        'Profile/Edit.vue',
        'Profile/Show.vue',
        'Profile/Partials/UpdateProfileInformationForm.vue',
        'Profile/Partials/UpdatePasswordForm.vue',
    ];
}

test('las pantallas del resto usan listas con líneas y no meten tarjetas dentro de tarjetas', function () {
    foreach (disenoRestoPaginas() as $page) {
        $source = File::get(resource_path('js/Pages/'.$page));

        expect($source)
            ->not->toContain('<table')
            ->not->toContain('<CardHeader')
            ->and(substr_count($source, '<h1'))->toBe(0, "{$page} no debe pintar su propio h1: lo pone la cabecera");
    }
});

test('gastos muestra los recibos como filas de historial con su importe', function () {
    $source = File::get(resource_path('js/Pages/Expenses/Index.vue'));

    expect($source)
        ->toContain('<HistoryRow')
        ->toContain(':amount="euros(expense.amount)"')
        ->not->toContain('divide-y divide-border');
});

test('en las pantallas con listas la separación es la línea gruesa y la fina', function () {
    $pages = [
        'Community/Index.vue',
        'Community/Show.vue',
        'Club/Index.vue',
        'Trips/Meetups.vue',
        'Workshop/Mine.vue',
        'Alerts/Index.vue',
        'Messaging/Index.vue',
    ];

    foreach ($pages as $page) {
        expect(File::get(resource_path('js/Pages/'.$page)))
            ->toContain('first:border-t-2 first:border-rule')
            ->toContain('border-rule-soft');
    }

    foreach (['Trips/Routes.vue', 'Providers/Index.vue'] as $page) {
        expect(File::get(resource_path('js/Pages/'.$page)))
            ->toContain('<HistoryRow');
    }
});

test('el perfil guarda con una barra fija que no tapan la barra inferior ni el asistente', function () {
    $assistant = File::get(resource_path('js/Components/AiChatWidget.vue'));

    expect($assistant)->toContain('bottom-[5.5rem]');

    foreach (['Partials/UpdateProfileInformationForm.vue', 'Partials/UpdatePasswordForm.vue'] as $partial) {
        $source = File::get(resource_path('js/Pages/Profile/'.$partial));

        expect($source)
            ->toContain('<BigButton')
            ->toContain('sticky bottom-[4.5rem]')
            ->toContain('pr-20');
    }
});

test('ajustes y perfil tienen los apartados con título propio y botones grandes', function () {
    $edit = File::get(resource_path('js/Pages/Profile/Edit.vue'));

    expect($edit)
        ->toContain('<PageCard title="Información personal">')
        ->toContain('<PageCard title="Cambiar contraseña">')
        ->toContain('<PageCard title="Avisos">')
        ->toContain('<PageCard title="Mis datos">')
        ->toContain('<BigButton');

    expect(File::get(resource_path('js/Pages/Settings/DataExport.vue')))
        ->toContain('<PageCard title="Exportar mis datos">')
        ->toContain('<PageCard title="Eliminar cuenta"');
});
