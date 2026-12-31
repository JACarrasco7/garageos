<?php

use App\Modules\Alerts\Jobs\EvaluateAlertsJob;
use App\Modules\Alerts\Jobs\RemindStaleKmJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// En el servidor hace falta una tarea cada minuto: php artisan schedule:run
// El latido permite a app:comprobar-produccion saber si el programador se está ejecutando.
Schedule::call(fn () => Cache::put('schedule:heartbeat', now()->timestamp, 3600))
    ->everyMinute()
    ->name('latido-del-programador');

Schedule::job(new EvaluateAlertsJob)->dailyAt('08:00')->name('avisos-de-vehiculos')->withoutOverlapping();
Schedule::job(new RemindStaleKmJob)->dailyAt('08:05')->name('recordatorio-kilometros')->withoutOverlapping();
Schedule::command('import:check-plates-expiry')->dailyAt('08:10');
Schedule::command('meetups:remind')->dailyAt('09:00')->name('recordatorio-quedadas')->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('02:00');
Schedule::command('backup:clean')->dailyAt('03:00');
Schedule::command('backup:monitor')->dailyAt('04:00');
Schedule::command('privacy:purge')->dailyAt('03:30')->name('limpieza-de-datos-caducados')->withoutOverlapping();
