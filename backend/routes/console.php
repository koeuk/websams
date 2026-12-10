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

Artisan::command('telegram:poll {--loop : Keep polling every 2 seconds} {--clear-webhook : Remove any active Telegram webhook before polling}', function () {
    if (! \App\Support\Telegram::token()) {
        return $this->error('Set the Telegram bot token in Settings first.');
    }
    if ($this->option('clear-webhook')) {
        $cleared = \App\Support\Telegram::deleteWebhook();
        if (! ($cleared['ok'] ?? false)) {
            return $this->error('Could not clear webhook: ' . ($cleared['description'] ?? 'unknown error'));
        }
        $this->info('Cleared active Telegram webhook.');
    }
    do {
        $res = \App\Support\Telegram::pollResult();
        if ($res['handled']) {
            $this->info("Handled {$res['handled']} update(s).");
        } elseif (! $res['ok'] && $res['error']) {
            $this->error($res['error']);
            if (! $this->option('loop')) {
                return 1;
            }
        }
        if ($this->option('loop')) {
            sleep(2);
        }
    } while ($this->option('loop'));
})->purpose('Fetch Telegram bot updates (use when Telegram cannot reach this server)');
