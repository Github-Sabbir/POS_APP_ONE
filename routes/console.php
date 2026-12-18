<?php
use Illuminate\Support\Facades\Schedule;

// Requires the standard Laravel scheduler cron entry: * * * * * php artisan schedule:run
Schedule::command('pos:backup-database')->dailyAt('02:00')->withoutOverlapping();
