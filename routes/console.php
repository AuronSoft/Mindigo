<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    Cache::put('ops.scheduler', time(), 600);
    dispatch(static function () {
        Cache::put('ops.worker', time(), 600);
    });
})->name('ops.heartbeat')->everyMinute()->onOneServer();

Artisan::command('ops:check', function () {
    $issues = [];
    try {
        foreach (['scheduler', 'worker'] as $component) {
            if (time() - (int) Cache::get('ops.'.$component, 0) > 180) {
                $issues[] = $component;
            }
        }
        if (Queue::size() > 100) {
            $issues[] = 'queue';
        }
        if (DB::table('failed_jobs')->where('failed_at', '>=', now()->subMinutes(10))->exists()) {
            $issues[] = 'failed_jobs';
        }
        if (disk_free_space(storage_path()) < 1073741824) {
            $issues[] = 'disk';
        }
    } catch (Throwable $e) {
        $issues[] = 'dependencies';
        report($e);
    }
    if ($issues) {
        Log::critical('Mindigo operational alert', ['issues' => $issues]);
        $this->error(implode(', ', $issues));

        return 1;
    }
    $this->info('OK');

    return 0;
});

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('news:fetch')
    ->everyThreeHours()
    ->runInBackground()
    ->withoutOverlapping();

Schedule::command('calendar:send-reminders')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('live-sessions:sync-providers')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('live-sessions:renew-provider-webhooks')
    ->dailyAt('03:15')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('live-sessions:cleanup-realtime')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('live-sessions:check-turn')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('live-sessions:prune-data')
    ->dailyAt('02:30')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('live-sessions:backup')
    ->dailyAt('01:30')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('live-sessions:dr-backup')
    ->dailyAt('01:00')
    ->withoutOverlapping(360)
    ->onOneServer();
