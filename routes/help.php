<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/ayuda', fn () => Inertia::render('Help/Index', [
    'meta' => [
        'title' => 'Ayuda',
        'description' => 'Cómo apuntar trabajos, poner avisos y compartir el historial de tu coche en GarageOS.',
        'canonical' => route('help.index'),
    ],
]))->name('help.index');
Route::redirect('/ayuda/{topic}', '/ayuda');
