<?php

use Illuminate\Support\Facades\Schedule;

// Clean expired pending carts daily.
Schedule::command('model:prune')->daily();
// Automatic daily backup (keep 14 days). Disable by removing this line if not wanted.
Schedule::command('nexora:backup --keep=14')->dailyAt('03:00');
