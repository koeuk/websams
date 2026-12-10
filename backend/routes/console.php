<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('attendance:check-alerts', function () {
    $sent = \App\Support\AttendanceAlerts::sweep();
    $this->info("Sent {$sent} attendance alert(s).");
})->purpose('Notify students and staff about low attendance');

\Illuminate\Support\Facades\Schedule::command('attendance:check-alerts')->dailyAt('18:00');
