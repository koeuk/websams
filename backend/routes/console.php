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

Artisan::command('telegram:poll {--loop : Keep polling every 2 seconds}', function () {
    if (! \App\Support\Telegram::token()) {
        return $this->error('Set the Telegram bot token in Settings first.');
    }
    do {
        $n = \App\Support\Telegram::poll();
        if ($n) {
            $this->info("Handled {$n} update(s).");
        }
        if ($this->option('loop')) {
            sleep(2);
        }
    } while ($this->option('loop'));
})->purpose('Fetch Telegram bot updates (use when Telegram cannot reach this server)');
