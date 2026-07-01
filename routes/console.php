<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reminders are due-checked hourly; each cadence is tracked independently so
// running more or less often only changes latency, never correctness.
Schedule::command('events:send-reminders')
    ->hourly()
    ->withoutOverlapping();
