<?php

declare(strict_types=1);

use App\Modules\Core\Auth\Role;
use App\Modules\Core\Auth\User;
use App\Modules\Core\Village\Village;
use App\Modules\Pemda\Actions\RegencyVillages;
use Database\Seeders\PemdaSampleSeeder;

it('redirects Pemda account to /pemda after login and blocks non-Pemda roles (S1 AC 1-3)', function () {
    $pemda = User::factory()->create([
        'email' => 'pemda-login@gianyar.test',
        'password' => 'secret-pass',
        'role' => Role::Pemda,
        'village_id' => null,
        'regency' => 'Gianyar',
    ]);

    expect(Role::Pemda->belongsToVillage())->toBeFalse();

    $this->post('/login', [
        'email' => 'pemda-login@gianyar.test',
        'password' => 'secret-pass',
    ])->assertRedirect('/pemda');

    $this->actingAs($pemda)->get('/pemda')->assertOk();

    // Pemda cannot open desa, bpd, or audits routes
    $this->actingAs($pemda)->get('/desa')->assertForbidden();
    $this->actingAs($pemda)->get('/bpd')->assertForbidden();
    $this->actingAs($pemda)->get('/audits/create')->assertForbidden();

    // Desa and BPD cannot open /pemda
    $village = Village::factory()->create(['regency' => 'Gianyar']);
    $desa = User::factory()->create(['role' => Role::Desa, 'village_id' => $village->id]);
    $bpd = User::factory()->create(['role' => Role::Bpd, 'village_id' => $village->id]);

    $this->actingAs($desa)->get('/pemda')->assertForbidden();
    $this->actingAs($bpd)->get('/pemda')->assertForbidden();
});

it('isolates regencies and demo clones via RegencyVillages (S1 AC 4-5)', function () {
    $gianyarA = Village::factory()->create(['regency' => 'Gianyar', 'is_demo' => false]);
    $bangli = Village::factory()->create(['regency' => 'Bangli', 'is_demo' => false]);
    $demoCloneA = Village::factory()->create(['regency' => 'Gianyar', 'is_demo' => true]);
    $demoCloneB = Village::factory()->create(['regency' => 'Gianyar', 'is_demo' => true]);

    $realPemda = User::factory()->create([
        'role' => Role::Pemda,
        'village_id' => null,
        'regency' => 'Gianyar',
    ]);

    $demoPemdaA = User::factory()->create([
        'role' => Role::Pemda,
        'village_id' => $demoCloneA->id,
        'regency' => 'Gianyar',
    ]);

    $action = app(RegencyVillages::class);

    $realIds = $action->for($realPemda)->pluck('id')->all();
    expect($realIds)->toContain($gianyarA->id)
        ->not->toContain($bangli->id)
        ->not->toContain($demoCloneA->id)
        ->not->toContain($demoCloneB->id);

    $demoIds = $action->for($demoPemdaA)->pluck('id')->all();
    expect($demoIds)->toContain($gianyarA->id)
        ->toContain($demoCloneA->id)
        ->not->toContain($demoCloneB->id)
        ->not->toContain($bangli->id);
});

it('seeds Pemda sample villages and account idempotently (S1 AC 6)', function () {
    Village::factory()->create([
        'slug' => config('sonar.demo.template_slug'),
        'name' => 'Desa Contoh',
        'regency' => 'Gianyar',
        'is_demo' => false,
    ]);

    $this->seed(PemdaSampleSeeder::class);
    $firstVillageCount = Village::query()->count();
    $firstUserCount = User::query()->count();

    $this->seed(PemdaSampleSeeder::class);
    expect(Village::query()->count())->toBe($firstVillageCount)
        ->and(User::query()->count())->toBe($firstUserCount)
        ->and(User::query()->where('email', 'pemda@gianyar.test')->first()?->role)->toBe(Role::Pemda);
});
