<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tickets:retry-queued')->everyMinute()->withoutOverlapping();
Schedule::command('tickets:close-resolved')->everyFiveMinutes()->withoutOverlapping();
