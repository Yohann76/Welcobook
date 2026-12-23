<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('billing:send-trial-reminders')->dailyAt('09:00')->timezone('Europe/Paris');

Schedule::command('campaigns:dispatch')->everyMinute()->withoutOverlapping();
