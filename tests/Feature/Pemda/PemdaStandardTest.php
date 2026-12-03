<?php

declare(strict_types=1);

use App\Modules\Audit\Models\Audit;
use App\Modules\Audit\Models\AuditItem;
use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use App\Modules\Core\Village\Village;
use App\Modules\Standard\Models\PriceStandard;
use Inertia\Testing\AssertableInertia as Assert;

function makePemdaUser(string $regency = 'Gianyar'): User
{
    return User::factory()->create([
        'role' => Role::Pemda,
        'village_id' => null,
        'regency' => $regency,
    ]);
}

it('lists, creates, updates, and enforces unique code per year and regency isolation (S3 AC 1-5)', function () {
    $pemdaGianyar = makePemdaUser('Gianyar');

    $gianyarStd = PriceStandard::factory()->create([
        'regency' => 'Gianyar',
        'code' => 'MAT-SMN-01',
        'name' => 'Semen Portland 50kg',
        'unit' => 'sak',
        'price_rp' => 70000,
        'year' => 2026,
        'source_ref' => 'Perbup Gianyar 2026',
    ]);

    $bangliStd = PriceStandard::factory()->create([
        'regency' => 'Bangli',
        'code' => 'MAT-BGL-01',
        'name' => 'Pasir Pasang',
        'unit' => 'm3',
        'price_rp' => 250000,
        'year' => 2026,
        'source_ref' => 'Perbup Bangli 2026',
    ]);

    // Index only returns Gianyar standards
    $this->actingAs($pemdaGianyar)
        ->get('/pemda/acuan?year=2026')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pemda/Standards', false)
            ->where('regency', 'Gianyar')
            ->where('year', 2026)
            ->where('can_write', true)
            ->has('standards', 1)
            ->where('standards.0.code', 'MAT-SMN-01')
        );

    // Store ignores regency from request and uses user's regency
    $this->actingAs($pemdaGianyar)
        ->post('/pemda/acuan', [
            'regency' => 'Bangli',
            'code' => 'MAT-PVB-01',
            'name' => 'Paving Block 8 cm',
            'unit' => 'm2',
            'price_rp' => 118000,
            'year' => 2026,
            'source_ref' => 'Perbup Gianyar No. 10/2026',
        ])
        ->assertRedirect();

    $created = PriceStandard::query()->where('code', 'MAT-PVB-01')->firstOrFail();
    expect($created->regency)->toBe('Gianyar');

    // Duplicate code in same regency + year fails validation
    $this->actingAs($pemdaGianyar)
        ->post('/pemda/acuan', [
            'code' => 'MAT-SMN-01',
            'name' => 'Duplikat Semen',
            'unit' => 'sak',
            'price_rp' => 75000,
            'year' => 2026,
            'source_ref' => 'Perbup Gianyar 2026',
        ])
        ->assertSessionHasErrors('code');

    // Update own standard succeeds
    $this->actingAs($pemdaGianyar)
        ->patch("/pemda/acuan/{$gianyarStd->id}", [
            'code' => 'MAT-SMN-01',
            'name' => 'Semen Portland 50kg (Revisi)',
            'unit' => 'sak',
            'price_rp' => 72000,
            'source_ref' => 'Perbup Gianyar Revisi 2026',
        ])
        ->assertRedirect();

    expect($gianyarStd->refresh()->price_rp)->toBe(72000);

    // Cross-regency update/delete returns 404
    $this->actingAs($pemdaGianyar)
        ->patch("/pemda/acuan/{$bangliStd->id}", [
            'code' => 'MAT-BGL-01',
            'name' => 'Hijack',
            'unit' => 'm3',
            'price_rp' => 1000,
            'source_ref' => 'Fake',
        ])
        ->assertNotFound();

    $this->actingAs($pemdaGianyar)
        ->delete("/pemda/acuan/{$bangliStd->id}")
        ->assertNotFound();

    // Deleting a standard used by audit items is rejected
    $village = Village::factory()->create(['regency' => 'Gianyar']);
    $audit = Audit::factory()->create(['village_id' => $village->id]);
    AuditItem::factory()->create([
        'audit_id' => $audit->id,
        'standard_id' => $gianyarStd->id,
    ]);

    $this->actingAs($pemdaGianyar)
        ->delete("/pemda/acuan/{$gianyarStd->id}")
        ->assertSessionHasErrors('standard');

    expect(PriceStandard::query()->whereKey($gianyarStd->id)->exists())->toBeTrue();

    // Deleting an unused standard succeeds
    $this->actingAs($pemdaGianyar)
        ->delete("/pemda/acuan/{$created->id}")
        ->assertRedirect();

    expect(PriceStandard::query()->whereKey($created->id)->exists())->toBeFalse();
});

it('copies catalog to next year, rejects duplicate copy, and exposes fallback_year (S3 AC 6-7)', function () {
    $pemda = makePemdaUser('Gianyar');

    PriceStandard::factory()->create([
        'regency' => 'Gianyar',
        'code' => 'MAT-01',
        'year' => 2026,
    ]);

    // Empty 2027 exposes fallback_year = 2026
    $this->actingAs($pemda)
        ->get('/pemda/acuan?year=2027')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pemda/Standards', false)
            ->where('fallback_year', 2026)
            ->has('standards', 0)
        );

    // Copy 2026 -> 2027 succeeds
    $this->actingAs($pemda)
        ->post('/pemda/acuan/salin-tahun', [
            'from_year' => 2026,
            'to_year' => 2027,
        ])
        ->assertRedirect(route('pemda.standards.index', ['year' => 2027]));

    expect(PriceStandard::query()->where('regency', 'Gianyar')->where('year', 2027)->count())->toBe(1);

    // Second copy to 2027 is rejected
    $this->actingAs($pemda)
        ->post('/pemda/acuan/salin-tahun', [
            'from_year' => 2026,
            'to_year' => 2027,
        ])
        ->assertSessionHasErrors('to_year');
});
