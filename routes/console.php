<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Refresh SLA states and escalate newly missed deadlines. Run the scheduler
// with `php artisan schedule:work` in development (cron in production).
Schedule::command('helpdesk:check-sla')
    ->everyFiveMinutes()
    ->withoutOverlapping();
