<?php

use Illuminate\Support\Facades\Schedule;

// Local: `composer run dev` (or `php artisan schedule:work`) runs these.
// Server: a cron job runs `php artisan schedule:run` every minute.

// Send due reminders.
Schedule::command('reminders:send')->everyMinute()->withoutOverlapping();

// Apply delete rules (move to trash) and empty the trash after 7 days.
Schedule::command('tasks:cleanup')->everyMinute()->withoutOverlapping();
