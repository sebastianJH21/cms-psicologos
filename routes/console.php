<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rodante: genera los festivos de hoy a hoy + 1 año. Zona horaria de la
// instalación (config('app.timezone'), ya aplicada por AppServiceProvider::boot()).
Schedule::command('festivos:generar')->dailyAt('03:00')->timezone(fn () => config('app.timezone'));
