<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/ayuda', 'Help/Index')->name('help.index');
Route::redirect('/ayuda/{topic}', '/ayuda');
