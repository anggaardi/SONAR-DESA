<?php

declare(strict_types=1);

use App\Modules\Audit\Enums\AuditStatus;
use App\Modules\Audit\Enums\PriceLabel;
use App\Modules\Audit\Models\Audit;
use App\Modules\Audit\Models\AuditItem;
use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use App\Modules\Core\Village\Village;
use App\Modules\Demo\Console\PurgeExpiredDemos;
use App\Modules\Standard\Models\PriceStandard;
use Inertia\Testing\AssertableInertia as Assert;

it('allows demo Pemda read-only access, blocks writes at backend, isolates clones, and purges with clone (S6 AC 1-5)', function () {
    $template = Village::factory()->create([
        'slug' => config('sonar.demo.template_slug'),
        'name' => 'Desa Contoh',
        'regency' => 'Gianyar',
        'district' => 'Gianyar',
        'is_demo' => false,
    ]);

    $std = PriceStandard::factory()->create([
        'regency' => 'Gianyar',
        'code' => 'MAT-DEMO-01',
        'year' => 2026,
    ]);

    // Start demo as Pemda -> redirects to /pemda
    $this->post('/demo/start/pemda')->assertRedirect('/pemda');

    /** @var User $demoPemda */
    $demoPemda = auth()->user();
    expect($demoPemda->role)->toBe(Role::Pemda)
        ->and($demoPemda->regency)->toBe('Gianyar')
        ->and($demoPemda->village_id)->not->toBeNull();

    // Sees can_write = false on Pemda pages
    $this->get('/pemda')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pemda/Recap', false)
            ->where('can_write', false)
        );

    // Item uploaded in own demo clone appears in queue
    $ownAudit = Audit::factory()->create(['village_id' => $demoPemda->village_id, 'status' => AuditStatus::NeedsReview]);
    AuditItem::factory()->create([
        'audit_id' => $ownAudit->id,
        'raw_name' => 'Item Klon Sendiri',
        'unit' => 'unit',
        'unit_price_rp' => 50000,
        'label' => PriceLabel::NoReference,
        'standard_id' => null,
    ]);

    $this->get('/pemda/tanpa-acuan?year=2026&tab=open')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pemda/Queue', false)
            ->where('can_write', false)
            ->where('groups.0.key', 'item klon sendiri')
        );

    // All write endpoints are rejected by pemda.write middleware; price_standards untouched
    $initialCount = PriceStandard::query()->count();

    $this->post('/pemda/acuan', [
        'code' => 'HACK-01',
        'name' => 'Hack',
        'unit' => 'unit',
        'price_rp' => 1000,
        'year' => 2026,
        'source_ref' => 'Demo',
    ])->assertRedirect()->assertSessionHas('error');

    $this->patch("/pemda/acuan/{$std->id}", [
        'code' => 'MAT-DEMO-01',
        'name' => 'Edited',
        'unit' => 'sak',
        'price_rp' => 1,
        'source_ref' => 'Demo',
    ])->assertRedirect()->assertSessionHas('error');

    $this->delete("/pemda/acuan/{$std->id}")
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(PriceStandard::query()->count())->toBe($initialCount)
        ->and($std->refresh()->price_rp)->not->toBe(1);

    // When demo clone expires, PurgeExpiredDemos removes the demo Pemda account too
    $cloneId = $demoPemda->village_id;
    Village::query()->whereKey($cloneId)->update(['demo_expires_at' => now()->subHour()]);

    $this->artisan(PurgeExpiredDemos::class)->assertSuccessful();

    expect(Village::query()->whereKey($cloneId)->exists())->toBeFalse()
        ->and(User::query()->whereKey($demoPemda->id)->exists())->toBeFalse();
});
