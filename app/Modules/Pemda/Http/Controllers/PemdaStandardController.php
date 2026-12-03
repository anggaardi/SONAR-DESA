<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Http\Controllers;

use App\Modules\Core\Auth\User;
use App\Modules\Pemda\Actions\CopyCatalogToYear;
use App\Modules\Pemda\Http\Requests\CopyCatalogYearRequest;
use App\Modules\Pemda\Http\Requests\StorePriceStandardRequest;
use App\Modules\Pemda\Http\Requests\UpdatePriceStandardRequest;
use App\Modules\Standard\Models\PriceStandard;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * S3 Katalog acuan harga (/pemda/acuan).
 */
final class PemdaStandardController
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $regency = (string) ($user->regency ?? '');
        $currentYear = CarbonImmutable::now((string) config('sonar.display_timezone', 'Asia/Makassar'))->year;
        $year = $request->integer('year', $currentYear);

        $existingYears = PriceStandard::query()
            ->where('regency', $regency)
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(static fn (mixed $y): int => (int) $y)
            ->all();

        $years = array_values(array_unique([$currentYear, $currentYear + 1, $year, ...$existingYears]));
        rsort($years);

        $standards = PriceStandard::query()
            ->where('regency', $regency)
            ->where('year', $year)
            ->withCount('items')
            ->orderBy('code')
            ->get()
            ->map(static fn (PriceStandard $s): array => [
                'id' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'unit' => $s->unit,
                'price_rp' => $s->price_rp,
                'source_ref' => $s->source_ref,
                'used_count' => (int) ($s->items_count ?? 0),
            ])
            ->all();

        $fallbackYear = null;
        if ($standards === [] && $existingYears !== []) {
            $fallbackYear = $existingYears[0];
        }

        return Inertia::render('pemda/Standards', [
            'regency' => $regency,
            'year' => $year,
            'years' => $years,
            'can_write' => $user->village?->is_demo !== true,
            'fallback_year' => $fallbackYear,
            'standards' => $standards,
        ]);
    }

    public function store(StorePriceStandardRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        PriceStandard::query()->create([
            'regency' => (string) $user->regency,
            'code' => trim((string) $validated['code']),
            'name' => trim((string) $validated['name']),
            'unit' => trim((string) $validated['unit']),
            'price_rp' => (int) $validated['price_rp'],
            'year' => (int) $validated['year'],
            'source_ref' => trim((string) $validated['source_ref']),
        ]);

        return back()->with('success', 'Acuan harga berhasil ditambahkan.');
    }

    public function update(UpdatePriceStandardRequest $request, PriceStandard $standard): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($standard->regency === $user->regency, 404);

        $validated = $request->validated();

        $standard->update([
            'code' => trim((string) $validated['code']),
            'name' => trim((string) $validated['name']),
            'unit' => trim((string) $validated['unit']),
            'price_rp' => (int) $validated['price_rp'],
            'source_ref' => trim((string) $validated['source_ref']),
        ]);

        return back()->with('success', 'Acuan harga berhasil diperbarui.');
    }

    public function destroy(Request $request, PriceStandard $standard): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($standard->regency === $user->regency, 404);

        $usedCount = $standard->items()->count();
        if ($usedCount > 0) {
            throw ValidationException::withMessages([
                'standard' => "Acuan ini dipakai {$usedCount} baris RAB, tidak bisa dihapus.",
            ]);
        }

        $standard->delete();

        return back()->with('success', 'Acuan harga berhasil dihapus.');
    }

    public function copyYear(CopyCatalogYearRequest $request, CopyCatalogToYear $copyAction): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $fromYear = (int) $request->validated('from_year');
        $toYear = (int) $request->validated('to_year');

        $copied = $copyAction->execute((string) $user->regency, $fromYear, $toYear);

        return redirect()
            ->route('pemda.standards.index', ['year' => $toYear])
            ->with('success', "{$copied} acuan harga berhasil disalin dari tahun {$fromYear} ke {$toYear}.");
    }
}
