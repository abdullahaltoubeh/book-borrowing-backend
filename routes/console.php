<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Daily return-date reminders. Run the scheduler with `php artisan schedule:work`
| locally, or a cron entry `* * * * * php artisan schedule:run` in production.
| Re-running is harmless: each reminder is sent at most once per book.
*/
Schedule::command('library:send-return-reminders')
    ->dailyAt(config('library.reminder_time'))
    ->withoutOverlapping();
