<?php

declare(strict_types=1);

use App\Modules\Demo\Console\PurgeExpiredDemos;
use App\Modules\Report\Console\PurgeReportCoordinates;
use Illuminate\Support\Facades\Schedule;

// M6-04, F6-3: demo villages unused for 24 hours are deleted every hour.
Schedule::command(PurgeExpiredDemos::class)->hourly()->withoutOverlapping();

// Adendum v1.2 (F26): purge raw citizen GPS coordinates 7 days after review cycle closure.
Schedule::command(PurgeReportCoordinates::class)->dailyAt('02:00')->withoutOverlapping();
