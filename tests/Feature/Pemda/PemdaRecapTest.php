<?php

declare(strict_types=1);

use App\Modules\Audit\Enums\AuditStatus;
use App\Modules\Audit\Enums\PriceLabel;
use App\Modules\Audit\Models\Audit;
use App\Modules\Audit\Models\AuditItem;
use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use App\Modules\Core\Village\Village;
use App\Modules\Project\Enums\PublicStatus;
use App\Modules\Project\Models\Project;
use App\Modules\Report\Enums\ReportKind;
use App\Modules\Report\Models\Report;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('builds recap per district and per village in priority order, filters by year, and keeps constant query count (S5 AC 1-5)', function () {
    $pemda = User::factory()->create([
        'role' => Role::Pemda,
        'village_id' => null,
        'regency' => 'Gianyar',
    ]);

    $vInReview = Village::factory()->create(['regency' => 'Gianyar', 'district' => 'Sukawati', 'name' => 'Desa Review', 'is_demo' => false]);
    $vAbove = Village::factory()->create(['regency' => 'Gianyar', 'district' => 'Ubud', 'name' => 'Desa Diatas', 'is_demo' => false]);
    $vNoAudit = Village::factory()->create(['regency' => 'Gianyar', 'district' => 'Payangan', 'name' => 'Desa Kosong', 'is_demo' => false]);

    // Village 1: published 2026 project in_review + 1 valid mismatch + 1 invalid mismatch (ignored)
    $a1 = Audit::factory()->create(['village_id' => $vInReview->id, 'status' => AuditStatus::Published]);
    AuditItem::factory()->create(['audit_id' => $a1->id, 'label' => PriceLabel::AboveStandard]);
    $p1 = Project::factory()->create([
        'village_id' => $vInReview->id,
        'audit_id' => $a1->id,
        'year' => 2026,
        'public_status' => PublicStatus::InReview,
        'published_at' => now(),
    ]);
    Report::factory()->create(['project_id' => $p1->id, 'kind' => ReportKind::Mismatch, 'invalid_reason' => null, 'superseded_by' => null]);
    Report::factory()->create(['project_id' => $p1->id, 'kind' => ReportKind::Mismatch, 'invalid_reason' => 'Duplikat', 'superseded_by' => null]);

    // Village 2: published 2026 project with 2 above_standard items + old 2025 project (excluded when year=2026)
    $a2 = Audit::factory()->create(['village_id' => $vAbove->id, 'status' => AuditStatus::Published]);
    AuditItem::factory()->count(2)->create(['audit_id' => $a2->id, 'label' => PriceLabel::AboveStandard]);
    Project::factory()->create([
        'village_id' => $vAbove->id,
        'audit_id' => $a2->id,
        'year' => 2026,
        'public_status' => PublicStatus::None,
        'published_at' => now(),
    ]);

    $a2Old = Audit::factory()->create(['village_id' => $vAbove->id, 'status' => AuditStatus::Published]);
    Project::factory()->create([
        'village_id' => $vAbove->id,
        'audit_id' => $a2Old->id,
        'year' => 2025,
        'public_status' => PublicStatus::None,
        'published_at' => now()->subYear(),
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($pemda)
        ->get('/pemda?year=2026')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pemda/Recap', false)
            ->where('summary.villages_total', 3)
            ->where('summary.villages_with_published', 2)
            ->where('summary.items_above_standard', 3)
            ->where('summary.projects_in_review', 1)
            ->where('villages.0.id', $vInReview->id)
            ->where('villages.0.valid_mismatch_reporters', 1)
            ->where('villages.1.id', $vAbove->id)
            ->where('villages.1.projects_published', 1)
            ->where('villages.2.id', $vNoAudit->id)
            ->where('villages.2.has_any_audit', false)
        );

    $queriesFor3 = count(DB::getQueryLog());

    // Add 5 more villages and verify query count does not grow (no N+1)
    Village::factory()->count(5)->create(['regency' => 'Gianyar', 'district' => 'Blahbatuh', 'is_demo' => false]);

    DB::flushQueryLog();
    $this->actingAs($pemda)->get('/pemda?year=2026')->assertOk();
    $queriesFor8 = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesFor8)->toBe($queriesFor3);
});
