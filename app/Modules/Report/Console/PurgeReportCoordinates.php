<?php

declare(strict_types=1);

namespace App\Modules\Report\Console;

use App\Modules\Report\Models\Report;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Adendum v1.2 (F26): UU PDP coordinate retention worker.
 *
 * Purges raw citizen GPS coordinates (lat, lng) from reports whose review cycle has been closed
 * for more than the configured retention period (default 7 days), while preserving aggregate distance_m.
 */
final class PurgeReportCoordinates extends Command
{
    protected $signature = 'privacy:purge-coordinates {--days= : Override retention days after review cycle closure}';

    protected $description = 'Purge raw citizen GPS coordinates from closed review cycles older than the retention window (UU PDP F26)';

    public function handle(): int
    {
        $daysOption = $this->option('days');
        $retentionDays = is_numeric($daysOption)
            ? max(0, (int) $daysOption)
            : max(0, (int) config('sonar.privacy.coordinate_retention_days', 7));

        $cutoff = CarbonImmutable::now()->subDays($retentionDays);

        $purged = Report::query()
            ->where(static function ($query): void {
                $query->whereNotNull('lat')->orWhereNotNull('lng');
            })
            ->whereHas('cycle', static function ($query) use ($cutoff): void {
                $query->whereNotNull('closed_at')->where('closed_at', '<=', $cutoff);
            })
            ->update([
                'lat' => null,
                'lng' => null,
            ]);

        Log::info('privacy.coordinates_purged', [
            'count' => $purged,
            'retention_days' => $retentionDays,
        ]);

        $this->info("Purged raw GPS coordinates from {$purged} report(s).");

        return self::SUCCESS;
    }
}
