<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Http\Controllers;

use App\Modules\Core\Auth\User;
use App\Modules\Pemda\Actions\BuildRegencyRecap;
use App\Modules\Pemda\Actions\RegencyVillages;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * S5 Rekap kabupaten (/pemda).
 */
final class PemdaRecapController
{
    public function index(
        Request $request,
        BuildRegencyRecap $buildRecap,
        RegencyVillages $regencyVillages,
    ): Response {
        /** @var User $user */
        $user = $request->user();
        $regency = (string) ($user->regency ?? '');
        $currentYear = CarbonImmutable::now((string) config('sonar.display_timezone', 'Asia/Makassar'))->year;
        $year = $request->integer('year', $currentYear);

        $projectYears = DB::table('projects')
            ->whereIn('village_id', $regencyVillages->for($user)->select('id'))
            ->whereNotNull('published_at')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(static fn (mixed $y): int => (int) $y)
            ->all();

        $years = array_values(array_unique([$currentYear, $year, ...$projectYears]));
        rsort($years);

        $recap = $buildRecap->execute($user, $year);

        return Inertia::render('pemda/Recap', [
            'regency' => $regency,
            'year' => $year,
            'years' => $years,
            'can_write' => $user->village?->is_demo !== true,
            'summary' => $recap['summary'],
            'districts' => $recap['districts'],
            'villages' => $recap['villages'],
        ]);
    }
}
