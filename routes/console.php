<?php

use Illuminate\Support\Facades\Schedule;

// Envía los correos en cola (SPEC §19). En el hosting, el cron ejecuta «schedule:run» cada minuto.
Schedule::command('queue:work --stop-when-empty --tries=3')->everyMinute()->withoutOverlapping();
