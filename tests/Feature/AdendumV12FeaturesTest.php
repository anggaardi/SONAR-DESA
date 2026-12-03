<?php

declare(strict_types=1);

use App\Modules\Audit\Enums\AuditStatus;
use App\Modules\Audit\Enums\PriceLabel;
use App\Modules\Audit\Models\Audit;
use App\Modules\Audit\Models\AuditItem;
use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use App\Modules\Core\Village\CurrentVillage;
use App\Modules\Core\Village\Village;
use App\Modules\Project\Enums\ProjectType;
use App\Modules\Project\Enums\PublicStatus;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Models\ProjectMeasurement;
use App\Modules\Report\Enums\ReportKind;
use App\Modules\Report\Http\Middleware\EnsureDeviceCookie;
use App\Modules\Report\Models\Report;
use App\Modules\Review\Models\ReviewCycle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function createPublishedProjectForAdendum(): array
{
    $village = Village::factory()->create();
    $audit = Audit::factory()->create([
        'village_id' => $village->id,
        'status' => AuditStatus::Published,
    ]);
    $project = Project::factory()->create([
        'village_id' => $village->id,
        'audit_id' => $audit->id,
        'slug' => 'proyek-adendum-'.uniqid(),
        'lat' => -8.5321000,
        'lng' => 115.3214000,
        'public_status' => PublicStatus::None,
        'published_at' => now(),
    ]);
    $cycle = ReviewCycle::create([
        'project_id' => $project->id,
        'opened_at' => now(),
    ]);
    $project->update(['current_cycle_id' => $cycle->id]);
    $measurement = ProjectMeasurement::factory()->create([
        'project_id' => $project->id,
        'name' => 'Tebal beton',
        'value' => 12,
        'unit' => 'cm',
    ]);

    return [$village, $project, $cycle, $measurement];
}

it('F22: accepts "Proyek tidak ditemukan di lokasi" with >= 2 photos, rejects 1 photo, and counts toward BPD threshold', function () {
    Storage::fake('local');
    [$village, $project, $cycle] = createPublishedProjectForAdendum();

    $warga1 = User::factory()->create(['role' => Role::Warga, 'village_id' => null]);

    // 1 photo is rejected for project_not_found
    $this->actingAs($warga1)
        ->withCookie(EnsureDeviceCookie::COOKIE, 'device-f22-1')
        ->post("/p/{$project->slug}/reports", [
            'project_not_found' => true,
            'photos' => [UploadedFile::fake()->image('pano1.jpg', 640, 480)],
            'note' => 'Tidak ada pengerjaan jalan di titik ini.',
            'lat' => -8.5321,
            'lng' => 115.3214,
            'accuracy_m' => 15,
        ])
        ->assertSessionHasErrors('photos');

    // 2 panoramic photos succeed without measurement answers
    $this->actingAs($warga1)
        ->withCookie(EnsureDeviceCookie::COOKIE, 'device-f22-1')
        ->post("/p/{$project->slug}/reports", [
            'project_not_found' => true,
            'photos' => [
                UploadedFile::fake()->image('pano1.jpg', 640, 480),
                UploadedFile::fake()->image('pano2.jpg', 640, 480),
            ],
            'note' => 'Lokasi masih berupa tanah kosong tanpa material.',
            'lat' => -8.5321,
            'lng' => 115.3214,
            'accuracy_m' => 15,
        ])
        ->assertRedirect();

    $report = Report::query()->where('project_id', $project->id)->firstOrFail();
    expect($report->kind)->toBe(ReportKind::NotFound)
        ->and($report->photos()->count())->toBe(2)
        ->and($report->answers()->count())->toBe(0);

    // 2 more distinct citizens reporting NotFound trigger InReview threshold (3 total)
    for ($i = 2; $i <= 3; $i++) {
        $warga = User::factory()->create(['role' => Role::Warga, 'village_id' => null]);
        $this->actingAs($warga)
            ->withCookie(EnsureDeviceCookie::COOKIE, "device-f22-{$i}")
            ->post("/p/{$project->slug}/reports", [
                'project_not_found' => true,
                'photos' => [
                    UploadedFile::fake()->image("pano{$i}a.jpg", 640, 480),
                    UploadedFile::fake()->image("pano{$i}b.jpg", 640, 480),
                ],
                'note' => 'Lokasi proyek nihil.',
                'lat' => -8.5321 + ($i * 0.0005),
                'lng' => 115.3214,
                'accuracy_m' => 15,
            ])
            ->assertRedirect();
    }

    expect($project->refresh()->public_status)->toBe(PublicStatus::InReview);
});

it('F23: allows BPD to publish RAB directly via Musdes mode and exposes published_by_role on public page', function () {
    Storage::fake('local');
    Storage::disk('local')->put('audits/musdes-rab.pdf', '%PDF-1.4 sample');

    $village = Village::factory()->create(['regency' => 'Gianyar']);
    $bpd = User::factory()->create([
        'village_id' => $village->id,
        'role' => Role::Bpd,
    ]);
    app(CurrentVillage::class)->set($village->id);

    $audit = Audit::factory()->create([
        'village_id' => $village->id,
        'status' => AuditStatus::Ready,
        'file_path' => 'audits/musdes-rab.pdf',
        'written_total_rp' => 1000000,
        'total_ack' => true,
    ]);

    AuditItem::factory()->create([
        'audit_id' => $audit->id,
        'position' => 1,
        'raw_name' => 'Rabat Beton K-125',
        'volume' => 10,
        'unit' => 'm3',
        'unit_price_rp' => 100000,
        'amount_rp' => 1000000,
        'label' => PriceLabel::WithinStandard,
        'corrected' => true,
    ]);

    // BPD can view /audits/{audit}
    $this->actingAs($bpd)
        ->get("/audits/{$audit->id}")
        ->assertOk();

    // BPD publishes directly
    $this->actingAs($bpd)
        ->post("/audits/{$audit->id}/publish", [
            'name' => 'Rabat Beton Banjar Musdes',
            'type' => ProjectType::Lainnya->value,
            'fund_source' => 'Dana Desa (DDS)',
            'year' => 2026,
            'lat' => -8.5321,
            'lng' => 115.3214,
            'total_ack' => true,
            'measurements' => [
                [
                    'name' => 'Volume Utama Pekerjaan',
                    'value' => 10,
                    'unit' => 'unit',
                    'how_to' => 'Ukur volume pekerjaan.',
                    'origin' => 'template',
                ],
            ],
        ])
        ->assertRedirect();

    $project = Project::withoutGlobalScope('village')->where('audit_id', $audit->id)->firstOrFail();
    expect($project->published_by_role)->toBe('bpd');

    $this->get("/p/{$project->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('project.published_by_role', 'bpd')
        );
});

it('F25: flags reports submitted within 15 minutes and 20 meters as clustered with shared cluster_group_id', function () {
    Storage::fake('local');
    [$village, $project, $cycle, $measurement] = createPublishedProjectForAdendum();

    $warga1 = User::factory()->create(['role' => Role::Warga, 'village_id' => null]);
    $warga2 = User::factory()->create(['role' => Role::Warga, 'village_id' => null]);
    $warga3 = User::factory()->create(['role' => Role::Warga, 'village_id' => null]);

    // Warga 1 & Warga 2 submit 5 meters apart within the same minute -> clustered
    $this->actingAs($warga1)
        ->withCookie(EnsureDeviceCookie::COOKIE, 'device-cluster-1')
        ->post("/p/{$project->slug}/reports", [
            'answers' => [['measurement_id' => $measurement->id, 'answer' => 'mismatch', 'measured_value' => '8']],
            'photos' => [UploadedFile::fake()->image('c1.jpg', 640, 480)],
            'lat' => -8.532100,
            'lng' => 115.321400,
            'accuracy_m' => 10,
        ])
        ->assertRedirect();

    $this->actingAs($warga2)
        ->withCookie(EnsureDeviceCookie::COOKIE, 'device-cluster-2')
        ->post("/p/{$project->slug}/reports", [
            'answers' => [['measurement_id' => $measurement->id, 'answer' => 'mismatch', 'measured_value' => '8']],
            'photos' => [UploadedFile::fake()->image('c2.jpg', 640, 480)],
            'lat' => -8.532130, // ~3.3 meters away
            'lng' => 115.321400,
            'accuracy_m' => 10,
        ])
        ->assertRedirect();

    // Warga 3 submits ~100 meters away (still within 300 m radius, outside 20 m cluster) -> not clustered
    $this->actingAs($warga3)
        ->withCookie(EnsureDeviceCookie::COOKIE, 'device-cluster-3')
        ->post("/p/{$project->slug}/reports", [
            'answers' => [['measurement_id' => $measurement->id, 'answer' => 'match']],
            'photos' => [UploadedFile::fake()->image('c3.jpg', 640, 480)],
            'lat' => -8.533000, // ~100 meters away
            'lng' => 115.321400,
            'accuracy_m' => 10,
        ])
        ->assertRedirect();

    $r1 = Report::query()->where('user_id', $warga1->id)->firstOrFail();
    $r2 = Report::query()->where('user_id', $warga2->id)->firstOrFail();
    $r3 = Report::query()->where('user_id', $warga3->id)->firstOrFail();

    expect($r1->is_clustered)->toBeTrue()
        ->and($r2->is_clustered)->toBeTrue()
        ->and($r1->cluster_group_id)->not->toBeNull()
        ->and($r1->cluster_group_id)->toBe($r2->cluster_group_id)
        ->and($r3->is_clustered)->toBeFalse()
        ->and($r3->cluster_group_id)->toBeNull();
});

it('F26: privacy:purge-coordinates purges lat/lng from closed cycles older than 7 days while keeping distance_m and active cycles', function () {
    [$village, $project, $activeCycle] = createPublishedProjectForAdendum();

    $oldClosedCycle = ReviewCycle::create([
        'project_id' => $project->id,
        'opened_at' => now()->subDays(20),
        'closed_at' => now()->subDays(10),
    ]);

    $recentClosedCycle = ReviewCycle::create([
        'project_id' => $project->id,
        'opened_at' => now()->subDays(5),
        'closed_at' => now()->subDays(2),
    ]);

    $oldReport = Report::factory()->create([
        'project_id' => $project->id,
        'cycle_id' => $oldClosedCycle->id,
        'lat' => -8.5321,
        'lng' => 115.3214,
        'distance_m' => '42.50',
    ]);

    $recentReport = Report::factory()->create([
        'project_id' => $project->id,
        'cycle_id' => $recentClosedCycle->id,
        'lat' => -8.5322,
        'lng' => 115.3215,
        'distance_m' => '18.00',
    ]);

    $activeReport = Report::factory()->create([
        'project_id' => $project->id,
        'cycle_id' => $activeCycle->id,
        'lat' => -8.5323,
        'lng' => 115.3216,
        'distance_m' => '12.00',
    ]);

    $this->artisan('privacy:purge-coordinates')
        ->assertSuccessful();

    $oldReport->refresh();
    $recentReport->refresh();
    $activeReport->refresh();

    expect($oldReport->lat)->toBeNull()
        ->and($oldReport->lng)->toBeNull()
        ->and($oldReport->distance_m)->toBe('42.50')
        ->and($recentReport->lat)->not->toBeNull()
        ->and($activeReport->lat)->not->toBeNull();
});
