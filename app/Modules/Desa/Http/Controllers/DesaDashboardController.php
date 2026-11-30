<?php

declare(strict_types=1);

namespace App\Modules\Desa\Http\Controllers;

use App\Modules\Audit\Enums\AuditStatus;
use App\Modules\Audit\Enums\PriceLabel;
use App\Modules\Audit\Models\Audit;
use App\Modules\Core\Village\CurrentVillage;
use App\Modules\Core\Village\Village;
use App\Modules\Project\Models\Project;
use App\Modules\Report\Models\Report;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * GET /desa — dashboard internal Pemerintah Desa (M2-06).
 */
final class DesaDashboardController
{
    public function index(Request $request): Response
    {
        $villageId = app(CurrentVillage::class)->id();

        /** @var Village $village */
        $village = Village::findOrFail($villageId);

        $projects = Project::where('village_id', $villageId)
            ->with(['audit', 'progressPhotos'])
            ->latest('id')
            ->get();

        $auditCounts = Audit::where('village_id', $villageId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $pendingReportsCount = Report::whereIn('project_id', $projects->pluck('id'))
            ->whereNull('invalid_reason')
            ->count();

        $inProgressAudits = Audit::where('village_id', $villageId)
            ->where('status', '!=', AuditStatus::Published)
            ->with('items')
            ->latest('id')
            ->get()
            ->map(fn (Audit $a) => [
                'id' => $a->id,
                'status' => $a->status->value,
                'source' => $a->source,
                'file_name' => $a->file_path ? basename($a->file_path) : 'Dokumen_RAB.pdf',
                'written_total_rp' => $a->written_total_rp,
                'items_count' => $a->items->count(),
                'needs_check_count' => $a->items->filter(fn ($item) => $item->label === PriceLabel::NeedsCheck && ! $item->corrected)->count(),
                'read_ms' => $a->read_ms,
                'error_code' => $a->error_code,
                'created_at' => $a->created_at?->toIso8601String(),
            ])
            ->values();

        $driver = (string) config('sonar.rab_reader.driver', 'fixture');
        $aiModel = (string) config('sonar.rab_reader.ai.model', 'google/gemini-1.5-flash');
        $aiProvider = (string) config('sonar.rab_reader.ai.provider', 'databyte');
        $hasApiKey = ! blank(config('sonar.rab_reader.ai.api_key'));
        $sampleAvailable = file_exists(base_path('database/seeders/assets/audits/sample-rab-melati.pdf'));

        return Inertia::render('desa/Dashboard', [
            'village' => [
                'id' => $village->id,
                'name' => $village->name,
                'slug' => $village->slug,
                'regency' => $village->regency,
            ],
            'ai_reader' => [
                'driver' => $driver,
                'provider' => $aiProvider,
                'model' => $aiModel,
                'is_ai_active' => $driver === 'ai' && $hasApiKey,
                'sample_available' => $sampleAvailable,
            ],
            'stats' => [
                'total_projects' => $projects->count(),
                'published_projects' => $projects->whereNotNull('published_at')->count(),
                'draft_projects' => $projects->whereNull('published_at')->count(),
                'pending_reports' => $pendingReportsCount,
                'audits_reading' => (int) ($auditCounts[AuditStatus::Reading->value] ?? 0),
                'audits_needs_review' => (int) ($auditCounts[AuditStatus::NeedsReview->value] ?? 0),
                'audits_ready' => (int) ($auditCounts[AuditStatus::Ready->value] ?? 0),
                'audits_read_failed' => (int) ($auditCounts[AuditStatus::ReadFailed->value] ?? 0),
            ],
            'in_progress_audits' => $inProgressAudits,
            'projects' => $projects->map(fn (Project $p) => [
                'id' => $p->id,
                'slug' => $p->slug,
                'name' => $p->name,
                'type' => $p->type->value,
                'fund_source' => $p->fund_source,
                'year' => $p->year,
                'progress_pct' => $p->progress_pct,
                'public_status' => $p->public_status->value,
                'is_published' => $p->isPublished(),
                'published_at' => $p->published_at?->toIso8601String(),
                'audit_id' => $p->audit_id,
                'audit_status' => $p->audit?->status->value,
                'photos_count' => $p->progressPhotos->count(),
            ])->values(),
        ]);
    }

    /**
     * GET /desa/projects — daftar proyek desa dengan status pemeriksaan harga (DESIGN.md §10).
     */
    public function projects(Request $request): Response
    {
        $villageId = app(CurrentVillage::class)->id();

        /** @var Village $village */
        $village = Village::findOrFail($villageId);

        $projects = Project::where('village_id', $villageId)
            ->with(['audit.items'])
            ->latest('id')
            ->get()
            ->map(function (Project $project): array {
                $items = $project->audit !== null ? $project->audit->items : collect();
                $needsCheckCount = $items->filter(fn ($i): bool => $i->label === PriceLabel::NeedsCheck && ! $i->corrected)->count();
                $aboveStandardItems = $items->filter(fn ($i): bool => $i->label === PriceLabel::AboveStandard);
                $withinStandardCount = $items->filter(fn ($i): bool => $i->label === PriceLabel::WithinStandard)->count();

                $priceLabelValue = PriceLabel::NoReference->value;
                $maxOverPct = null;
                if ($needsCheckCount > 0) {
                    $priceLabelValue = PriceLabel::NeedsCheck->value;
                } elseif ($aboveStandardItems->isNotEmpty()) {
                    $priceLabelValue = PriceLabel::AboveStandard->value;
                    $maxOverPct = (int) $aboveStandardItems->max('over_pct');
                } elseif ($withinStandardCount > 0) {
                    $priceLabelValue = PriceLabel::WithinStandard->value;
                }

                $totalRp = $project->audit !== null && $project->audit->written_total_rp !== null
                    ? $project->audit->written_total_rp
                    : (int) $items->sum('amount_rp');

                return [
                    'id' => $project->id,
                    'slug' => $project->slug,
                    'name' => $project->name,
                    'type' => $project->type->value,
                    'fund_source' => $project->fund_source,
                    'year' => $project->year,
                    'progress_pct' => $project->progress_pct,
                    'public_status' => $project->public_status->value,
                    'is_published' => $project->isPublished(),
                    'published_at' => $project->published_at?->toIso8601String(),
                    'total_rp' => $totalRp,
                    'price_label' => $priceLabelValue,
                    'max_over_pct' => $maxOverPct,
                ];
            })
            ->values();

        return Inertia::render('desa/Projects', [
            'village' => [
                'id' => $village->id,
                'name' => $village->name,
                'slug' => $village->slug,
                'regency' => $village->regency,
            ],
            'projects' => $projects,
        ]);
    }
}
