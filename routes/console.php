<?php

use Illuminate\Support\Facades\Schedule;

/*
| El spec de Pey no define webhooks: el estatus se obtiene consultando la API.
| Activa el scheduler con `php artisan schedule:work` (local) o un cron de
| `php artisan schedule:run` cada minuto (producción).
*/
Schedule::command('pey:sync')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
