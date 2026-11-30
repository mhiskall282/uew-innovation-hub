<?php

use App\Services\SystemHealth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled maintenance
|--------------------------------------------------------------------------
| Run by `php artisan schedule:work` (started by docker/entrypoint.sh unless
| RUN_SCHEDULER=false) or by cron calling `php artisan schedule:run` every
| minute. Only data with no business value is removed here:
|
|   - expired or used one-time codes (VerificationCode::prunable)
|   - failed queue jobs older than 30 days
|   - expired cache locks and finished job batches
|
| Notifications, the audit log and soft-deleted records follow the retention
| periods in config/hub.php (docs/07-database/data-retention.md).
*/

// Heartbeat for the System health page: proves the scheduler is running.
Schedule::call(fn () => Cache::put(SystemHealth::SCHEDULER_HEARTBEAT_KEY, now()->toIso8601String(), now()->addHour()))
    ->everyMinute()->name('hub:heartbeat')->onOneServer();

// Retention periods from config/hub.php (read notifications 180 days; audit log and
// deleted records kept until the Hub sets RETENTION_* on Render).
Schedule::command('hub:prune')->daily()->at('02:30')->withoutOverlapping()->onOneServer();

Schedule::command('model:prune')->daily()->at('02:00')->withoutOverlapping()->onOneServer();
Schedule::command('queue:prune-failed', ['--hours' => 720])->daily()->at('02:15')->onOneServer();
Schedule::command('queue:prune-batches', ['--hours' => 168])->daily()->at('02:20')->onOneServer();
