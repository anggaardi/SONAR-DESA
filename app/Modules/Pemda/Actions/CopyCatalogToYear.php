<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Actions;

use App\Modules\Standard\Models\PriceStandard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Copies a regency's price standard catalog from one fiscal year to the next (PRD Pemda DP4 & S3).
 */
final class CopyCatalogToYear
{
    public function execute(string $regency, int $fromYear, int $toYear): int
    {
        if ($toYear !== $fromYear + 1) {
            throw ValidationException::withMessages([
                'to_year' => 'Tahun tujuan salin katalog harus tepat satu tahun setelah tahun asal.',
            ]);
        }

        $targetExists = PriceStandard::query()
            ->where('regency', $regency)
            ->where('year', $toYear)
            ->exists();

        if ($targetExists) {
            throw ValidationException::withMessages([
                'to_year' => "Katalog tahun {$toYear} sudah terisi. Ubah acuan satu per satu di tahun tersebut.",
            ]);
        }

        $sourceRows = PriceStandard::query()
            ->where('regency', $regency)
            ->where('year', $fromYear)
            ->orderBy('code')
            ->get();

        if ($sourceRows->isEmpty()) {
            throw ValidationException::withMessages([
                'from_year' => "Katalog tahun {$fromYear} masih kosong dan belum bisa disalin.",
            ]);
        }

        return DB::transaction(static function () use ($sourceRows, $toYear): int {
            $copied = 0;

            foreach ($sourceRows as $row) {
                PriceStandard::query()->create([
                    'regency' => $row->regency,
                    'code' => $row->code,
                    'name' => $row->name,
                    'unit' => $row->unit,
                    'price_rp' => $row->price_rp,
                    'year' => $toYear,
                    'source_ref' => $row->source_ref,
                ]);
                $copied++;
            }

            return $copied;
        });
    }
}
