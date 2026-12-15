<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Nightly database dump.
|
| The dump is written to the backups disk and pruned to the retention window
| inside the command, so this line only has to decide *when*. Running it on
| every environment keeps a developer machine recoverable too; `backup_disk`
| decides whether a copy also leaves the machine.
*/
Schedule::command('db:backup')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backup.log'));

/*
| Failed jobs accumulate forever otherwise, and a failed job is a notification
| somebody never received.
*/
Schedule::command('queue:prune-failed --hours=720')
    ->dailyAt('02:30');

/*
| Audit rows are append-only, so nothing removes them on its own. Weekly is
| often enough for a year-long window, and off-peak so the delete never lands
| in the middle of a working day.
*/
Schedule::command('audit:prune')
    ->weeklyOn(0, '03:00');
