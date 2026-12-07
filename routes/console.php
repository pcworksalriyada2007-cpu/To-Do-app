<?php

use Illuminate\Support\Facades\Schedule;

// Send due reminders every minute.
// Local: `composer run dev` (or `php artisan schedule:work`) runs this.
// Server: a cron job runs `php artisan schedule:run` every minute.
Schedule::command('reminders:send')->everyMinute()->withoutOverlapping();
