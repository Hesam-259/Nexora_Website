<?php

use Illuminate\Support\Facades\Schedule;

// Expire subscriptions/licenses and release abandoned stock reservations every 15 minutes.
Schedule::command('nexora:expire')->everyFifteenMinutes()->withoutOverlapping();
// Automatic daily backup (keep 14 days). Disable by removing this line if not wanted.
Schedule::command('nexora:backup --keep=14')->dailyAt('03:00')->withoutOverlapping();
