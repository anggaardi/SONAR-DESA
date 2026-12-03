<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Http\Controllers;

use App\Modules\Core\Auth\User;
use App\Modules\Pemda\Actions\BuildNoReferenceQueue;
use App\Modules\Standard\Models\PriceStandard;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * S4 Antrean "Tanpa Acuan" (/pemda/tanpa-acuan).
 */
final class PemdaQueueController
{
    public function index(Request $request, BuildNoReferenceQueue $buildQueue): Response
    {
        /** @var User $user */
        $user = $request->user();
        $regency = (string) ($user->regency ?? '');
        $currentYear = CarbonImmutable::now((string) config('sonar.display_timezone', 'Asia/Makassar'))->year;
        $year = $request->integer('year', $currentYear);
        $tab = (string) $request->query('tab', 'open');

        $existingYears = PriceStandard::query()
            ->where('regency', $regency)
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(static fn (mixed $y): int => (int) $y)
            ->all();

        $years = array_values(array_unique([$currentYear, $currentYear + 1, $year, ...$existingYears]));
        rsort($years);

        $queue = $buildQueue->execute($user, $year, $tab);

        return Inertia::render('pemda/Queue', [
            'regency' => $regency,
            'year' => $year,
            'years' => $years,
            'can_write' => $user->village?->is_demo !== true,
            'tab' => $queue['tab'],
            'counts' => $queue['counts'],
            'groups' => $queue['groups'],
        ]);
    }
}
