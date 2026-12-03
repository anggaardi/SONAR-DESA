<?php

declare(strict_types=1);

use App\Modules\Audit\Enums\AuditStatus;
use App\Modules\Audit\Enums\PriceLabel;
use App\Modules\Audit\Models\Audit;
use App\Modules\Audit\Models\AuditItem;
use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use App\Modules\Core\Village\Village;
use Inertia\Testing\AssertableInertia as Assert;

it('groups no_reference items across regency villages, computes median only for >= 3 villages, excludes reading & other regencies, and moves to covered tab (S4 AC 1-6)', function () {
    $pemda = User::factory()->create([
        'role' => Role::Pemda,
        'village_id' => null,
        'regency' => 'Gianyar',
    ]);

    $v1 = Village::factory()->create(['regency' => 'Gianyar', 'name' => 'Desa A', 'is_demo' => false]);
    $v2 = Village::factory()->create(['regency' => 'Gianyar', 'name' => 'Desa B', 'is_demo' => false]);
    $v3 = Village::factory()->create(['regency' => 'Gianyar', 'name' => 'Desa C', 'is_demo' => false]);
    $vBangli = Village::factory()->create(['regency' => 'Bangli', 'name' => 'Desa Bangli', 'is_demo' => false]);

    // 3 Gianyar villages have "Paving Block 8 cm" with whitespace/case variation -> 1 group, median = 118000
    foreach ([[$v1, 'Paving Block 8 cm', 115000], [$v2, 'paving  block 8 cm', 118000], [$v3, 'Paving Block 8 cm', 125000]] as [$village, $rawName, $price]) {
        $audit = Audit::factory()->create(['village_id' => $village->id, 'status' => AuditStatus::Published]);
        AuditItem::factory()->create([
            'audit_id' => $audit->id,
            'raw_name' => $rawName,
            'unit' => 'm2',
            'unit_price_rp' => $price,
            'label' => PriceLabel::NoReference,
            'standard_id' => null,
        ]);
    }

    // Only 2 Gianyar villages have "Cat Tembok 5 kg" -> median must be null
    foreach ([[$v1, 140000], [$v2, 150000]] as [$village, $price]) {
        $audit = Audit::factory()->create(['village_id' => $village->id, 'status' => AuditStatus::NeedsReview]);
        AuditItem::factory()->create([
            'audit_id' => $audit->id,
            'raw_name' => 'Cat Tembok 5 kg',
            'unit' => 'kaleng',
            'unit_price_rp' => $price,
            'label' => PriceLabel::NoReference,
            'standard_id' => null,
        ]);
    }

    // Reading audit must be excluded
    $readingAudit = Audit::factory()->create(['village_id' => $v1->id, 'status' => AuditStatus::Reading]);
    AuditItem::factory()->create([
        'audit_id' => $readingAudit->id,
        'raw_name' => 'Item Masih Dibaca',
        'unit' => 'unit',
        'unit_price_rp' => 50000,
        'label' => PriceLabel::NoReference,
        'standard_id' => null,
    ]);

    // Other regency must be excluded
    $bangliAudit = Audit::factory()->create(['village_id' => $vBangli->id, 'status' => AuditStatus::Published]);
    AuditItem::factory()->create([
        'audit_id' => $bangliAudit->id,
        'raw_name' => 'Item Bangli Saja',
        'unit' => 'unit',
        'unit_price_rp' => 50000,
        'label' => PriceLabel::NoReference,
        'standard_id' => null,
    ]);

    $this->actingAs($pemda)
        ->get('/pemda/tanpa-acuan?year=2026&tab=open')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pemda/Queue', false)
            ->where('counts.open', 2)
            ->where('counts.covered', 0)
            ->has('groups', 2)
            ->where('groups.0.key', 'paving block 8 cm')
            ->where('groups.0.village_count', 3)
            ->where('groups.0.median_unit_price_rp', 118000)
            ->where('groups.0.median_unit', 'm2')
            ->where('groups.1.key', 'cat tembok 5 kg')
            ->where('groups.1.village_count', 2)
            ->where('groups.1.median_unit_price_rp', null)
        );

    // Turning "Paving Block 8 cm" into a standard moves it to the "covered" tab
    $this->actingAs($pemda)
        ->post('/pemda/acuan', [
            'code' => 'MAT-PVB-08',
            'name' => 'Paving Block 8 cm',
            'unit' => 'm2',
            'price_rp' => 118000,
            'year' => 2026,
            'source_ref' => 'Perbup Gianyar 2026',
        ])
        ->assertRedirect();

    $this->actingAs($pemda)
        ->get('/pemda/tanpa-acuan?year=2026&tab=covered')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pemda/Queue', false)
            ->where('counts.open', 1)
            ->where('counts.covered', 1)
            ->where('groups.0.key', 'paving block 8 cm')
        );
});
