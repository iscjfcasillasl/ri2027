<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PLA-050: una sola convocatoria activa; las vencidas se desactivan a diario.
Schedule::command('convocatorias:desactivar-vencidas')->dailyAt('00:05');
