<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Actions;

use App\Modules\Audit\Enums\AuditStatus;
use App\Modules\Audit\Enums\PriceLabel;
use App\Modules\Core\Auth\User;
use App\Modules\Standard\Models\PriceStandard;
use Illuminate\Support\Facades\DB;

/**
 * Groups no_reference audit items across a regency's villages (PRD Pemda DP7, DP9, §6.5, S4).
 */
final class BuildNoReferenceQueue
{
    public function __construct(private readonly RegencyVillages $regencyVillages) {}

    /**
     * @return array{
     *     tab: 'open'|'covered',
     *     counts: array{open: int, covered: int},
     *     groups: list<array{
     *         key: string,
     *         sample_name: string,
     *         units: list<string>,
     *         village_count: int,
     *         item_count: int,
     *         median_unit_price_rp: int|null,
     *         median_unit: string|null,
     *         village_names: list<string>
     *     }>
     * }
     */
    public function execute(User $pemda, int $year, string $requestedTab = 'open'): array
    {
        $tab = $requestedTab === 'covered' ? 'covered' : 'open';
        $regency = (string) ($pemda->regency ?? '');

        $villageIds = $this->regencyVillages->for($pemda)->pluck('id')->all();

        if ($villageIds === []) {
            return [
                'tab' => $tab,
                'counts' => ['open' => 0, 'covered' => 0],
                'groups' => [],
            ];
        }

        $eligibleStatuses = [
            AuditStatus::NeedsReview->value,
            AuditStatus::Ready->value,
            AuditStatus::Published->value,
        ];

        $rows = DB::table('audit_items')
            ->join('audits', 'audits.id', '=', 'audit_items.audit_id')
            ->join('villages', 'villages.id', '=', 'audits.village_id')
            ->whereIn('audits.village_id', $villageIds)
            ->whereIn('audits.status', $eligibleStatuses)
            ->where('audit_items.label', PriceLabel::NoReference->value)
            ->whereNull('audit_items.standard_id')
            ->select([
                'audit_items.raw_name',
                'audit_items.unit',
                'audit_items.unit_price_rp',
                'audits.village_id',
                'villages.name as village_name',
            ])
            ->get();

        // Standard names already present in this regency's catalog for the selected year (DP7).
        $coveredKeys = [];
        $standardNames = PriceStandard::query()
            ->where('regency', $regency)
            ->where('year', $year)
            ->pluck('name');

        foreach ($standardNames as $standardName) {
            $coveredKeys[self::normalizeKey((string) $standardName)] = true;
        }

        /** @var array<string, list<object>> $buckets */
        $buckets = [];
        foreach ($rows as $row) {
            $key = self::normalizeKey((string) $row->raw_name);
            if ($key === '') {
                continue;
            }
            $buckets[$key][] = $row;
        }

        $openGroups = [];
        $coveredGroups = [];

        foreach ($buckets as $key => $items) {
            $nameCounts = [];
            $unitCounts = [];
            $villageMap = [];

            foreach ($items as $item) {
                $rawName = trim((string) $item->raw_name);
                $nameCounts[$rawName] = ($nameCounts[$rawName] ?? 0) + 1;

                $unit = trim((string) ($item->unit ?? ''));
                if ($unit !== '') {
                    $unitCounts[$unit] = ($unitCounts[$unit] ?? 0) + 1;
                }

                $villageMap[(int) $item->village_id] = (string) $item->village_name;
            }

            arsort($nameCounts);
            $sampleName = (string) array_key_first($nameCounts);

            arsort($unitCounts);
            $units = array_map(strval(...), array_keys($unitCounts));
            $topUnit = $units[0] ?? null;

            // DP9: median only when >= 3 distinct villages have a non-null unit_price_rp for the most common unit.
            $medianPrice = null;
            $medianUnit = null;
            if ($topUnit !== null) {
                $pricesForTopUnit = [];
                $villagesWithTopUnitPrice = [];

                foreach ($items as $item) {
                    $itemUnit = trim((string) ($item->unit ?? ''));
                    if ($itemUnit === $topUnit && $item->unit_price_rp !== null) {
                        $pricesForTopUnit[] = (int) $item->unit_price_rp;
                        $villagesWithTopUnitPrice[(int) $item->village_id] = true;
                    }
                }

                if (count($villagesWithTopUnitPrice) >= 3 && $pricesForTopUnit !== []) {
                    $medianPrice = self::median($pricesForTopUnit);
                    $medianUnit = $topUnit;
                }
            }

            $villageNames = array_values($villageMap);
            sort($villageNames);

            $group = [
                'key' => $key,
                'sample_name' => $sampleName,
                'units' => $units,
                'village_count' => count($villageMap),
                'item_count' => count($items),
                'median_unit_price_rp' => $medianPrice,
                'median_unit' => $medianUnit,
                'village_names' => $villageNames,
            ];

            if (isset($coveredKeys[$key])) {
                $coveredGroups[] = $group;
            } else {
                $openGroups[] = $group;
            }
        }

        $sorter = static function (array $a, array $b): int {
            return ($b['village_count'] <=> $a['village_count'])
                ?: ($b['item_count'] <=> $a['item_count'])
                ?: strcmp($a['sample_name'], $b['sample_name']);
        };

        usort($openGroups, $sorter);
        usort($coveredGroups, $sorter);

        return [
            'tab' => $tab,
            'counts' => [
                'open' => count($openGroups),
                'covered' => count($coveredGroups),
            ],
            'groups' => $tab === 'covered' ? $coveredGroups : $openGroups,
        ];
    }

    public static function normalizeKey(string $rawName): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($rawName)) ?? trim($rawName);

        return mb_strtolower($collapsed);
    }

    /**
     * @param  non-empty-list<int>  $values
     */
    private static function median(array $values): int
    {
        sort($values);
        $count = count($values);
        $mid = intdiv($count, 2);

        if ($count % 2 === 1) {
            return $values[$mid];
        }

        return (int) round(($values[$mid - 1] + $values[$mid]) / 2);
    }
}
