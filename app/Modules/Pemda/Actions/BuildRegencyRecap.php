<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Actions;

use App\Modules\Audit\Enums\PriceLabel;
use App\Modules\Core\Auth\User;
use App\Modules\Project\Enums\PublicStatus;
use App\Modules\Report\Enums\ReportKind;
use Illuminate\Support\Facades\DB;

/**
 * Builds the regency recap per district and per village with constant query count (no N+1).
 * PRD Pemda §6.5, §6.6, S5.
 */
final class BuildRegencyRecap
{
    public function __construct(private readonly RegencyVillages $regencyVillages) {}

    /**
     * @return array{
     *     summary: array{
     *         villages_total: int,
     *         villages_with_published: int,
     *         items_above_standard: int,
     *         items_no_reference: int,
     *         projects_in_review: int
     *     },
     *     districts: list<array{
     *         name: string,
     *         villages_total: int,
     *         villages_with_published: int,
     *         items_above_standard: int,
     *         projects_in_review: int
     *     }>,
     *     villages: list<array{
     *         id: int,
     *         name: string,
     *         slug: string,
     *         district: string|null,
     *         projects_published: int,
     *         items_above_standard: int,
     *         items_no_reference: int,
     *         valid_mismatch_reporters: int,
     *         projects_in_review: int,
     *         has_any_audit: bool
     *     }>
     * }
     */
    public function execute(User $pemda, int $year): array
    {
        $villages = $this->regencyVillages
            ->for($pemda)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'district']);

        if ($villages->isEmpty()) {
            return [
                'summary' => [
                    'villages_total' => 0,
                    'villages_with_published' => 0,
                    'items_above_standard' => 0,
                    'items_no_reference' => 0,
                    'projects_in_review' => 0,
                ],
                'districts' => [],
                'villages' => [],
            ];
        }

        $villageIds = $villages->pluck('id')->all();

        // 1. Published projects in the selected year per village
        $projectStats = DB::table('projects')
            ->whereIn('village_id', $villageIds)
            ->whereNotNull('published_at')
            ->where('year', $year)
            ->groupBy('village_id')
            ->select([
                'village_id',
                DB::raw('COUNT(*) as projects_published'),
                DB::raw("SUM(CASE WHEN public_status = '".PublicStatus::InReview->value."' THEN 1 ELSE 0 END) as projects_in_review"),
            ])
            ->get()
            ->keyBy('village_id');

        // 2. Audit items (above_standard & no_reference) on published projects in the selected year
        $itemStats = DB::table('audit_items')
            ->join('projects', 'projects.audit_id', '=', 'audit_items.audit_id')
            ->whereIn('projects.village_id', $villageIds)
            ->whereNotNull('projects.published_at')
            ->where('projects.year', $year)
            ->groupBy('projects.village_id')
            ->select([
                'projects.village_id',
                DB::raw("SUM(CASE WHEN audit_items.label = '".PriceLabel::AboveStandard->value."' THEN 1 ELSE 0 END) as items_above_standard"),
                DB::raw("SUM(CASE WHEN audit_items.label = '".PriceLabel::NoReference->value."' THEN 1 ELSE 0 END) as items_no_reference"),
            ])
            ->get()
            ->keyBy('village_id');

        // 3. Valid distinct mismatch/not_found reporters on published projects in the selected year
        $thresholdKinds = array_map(static fn (ReportKind $k): string => $k->value, ReportKind::thresholdKinds());
        $reportStats = DB::table('reports')
            ->join('projects', 'projects.id', '=', 'reports.project_id')
            ->whereIn('projects.village_id', $villageIds)
            ->whereNotNull('projects.published_at')
            ->where('projects.year', $year)
            ->whereIn('reports.kind', $thresholdKinds)
            ->whereNull('reports.invalid_reason')
            ->whereNull('reports.superseded_by')
            ->groupBy('projects.village_id')
            ->select([
                'projects.village_id',
                DB::raw('COUNT(DISTINCT reports.user_id) as valid_mismatch_reporters'),
            ])
            ->get()
            ->keyBy('village_id');

        // 4. Villages that have ever uploaded at least one audit
        $villagesWithAudit = DB::table('audits')
            ->whereIn('village_id', $villageIds)
            ->distinct()
            ->pluck('village_id')
            ->flip()
            ->all();

        $villageRows = [];
        $districtBuckets = [];

        $summary = [
            'villages_total' => $villages->count(),
            'villages_with_published' => 0,
            'items_above_standard' => 0,
            'items_no_reference' => 0,
            'projects_in_review' => 0,
        ];

        foreach ($villages as $village) {
            $vid = $village->id;
            $pStat = $projectStats->get($vid);
            $iStat = $itemStats->get($vid);
            $rStat = $reportStats->get($vid);

            $projectsPublished = (int) ($pStat->projects_published ?? 0);
            $projectsInReview = (int) ($pStat->projects_in_review ?? 0);
            $itemsAbove = (int) ($iStat->items_above_standard ?? 0);
            $itemsNoRef = (int) ($iStat->items_no_reference ?? 0);
            $validReporters = (int) ($rStat->valid_mismatch_reporters ?? 0);
            $hasAnyAudit = array_key_exists($vid, $villagesWithAudit);

            $villageRows[] = [
                'id' => $vid,
                'name' => $village->name,
                'slug' => $village->slug,
                'district' => $village->district,
                'projects_published' => $projectsPublished,
                'items_above_standard' => $itemsAbove,
                'items_no_reference' => $itemsNoRef,
                'valid_mismatch_reporters' => $validReporters,
                'projects_in_review' => $projectsInReview,
                'has_any_audit' => $hasAnyAudit,
            ];

            if ($projectsPublished > 0) {
                $summary['villages_with_published']++;
            }
            $summary['items_above_standard'] += $itemsAbove;
            $summary['items_no_reference'] += $itemsNoRef;
            $summary['projects_in_review'] += $projectsInReview;

            $districtName = ($village->district !== null && trim($village->district) !== '')
                ? trim($village->district)
                : 'Lainnya';

            if (! isset($districtBuckets[$districtName])) {
                $districtBuckets[$districtName] = [
                    'name' => $districtName,
                    'villages_total' => 0,
                    'villages_with_published' => 0,
                    'items_above_standard' => 0,
                    'projects_in_review' => 0,
                ];
            }

            $districtBuckets[$districtName]['villages_total']++;
            if ($projectsPublished > 0) {
                $districtBuckets[$districtName]['villages_with_published']++;
            }
            $districtBuckets[$districtName]['items_above_standard'] += $itemsAbove;
            $districtBuckets[$districtName]['projects_in_review'] += $projectsInReview;
        }

        // Priority ordering (DP11 & §6.5): projects_in_review desc -> items_above_standard desc -> never uploaded first -> name asc.
        usort($villageRows, static function (array $a, array $b): int {
            return ($b['projects_in_review'] <=> $a['projects_in_review'])
                ?: ($b['items_above_standard'] <=> $a['items_above_standard'])
                ?: (($a['has_any_audit'] ? 1 : 0) <=> ($b['has_any_audit'] ? 1 : 0))
                ?: strcmp($a['name'], $b['name']);
        });

        $districts = array_values($districtBuckets);
        usort($districts, static function (array $a, array $b): int {
            return ($b['projects_in_review'] <=> $a['projects_in_review'])
                ?: ($b['items_above_standard'] <=> $a['items_above_standard'])
                ?: strcmp($a['name'], $b['name']);
        });

        return [
            'summary' => $summary,
            'districts' => $districts,
            'villages' => $villageRows,
        ];
    }
}
