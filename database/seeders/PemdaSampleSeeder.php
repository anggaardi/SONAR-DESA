<?php

declare(strict_types=1);

namespace Database\Seeders;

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
use App\Modules\Review\Models\ReviewCycle;
use App\Modules\Standard\Models\PriceStandard;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Idempotent sample data for Pemda (PRD Pemda DP5, S1, S4, S5).
 *
 * Uses no factories so it works safely in production.
 * Seeds:
 * - district for Desa Contoh ("Gianyar")
 * - Pemda account pemda@gianyar.test (password only in local env)
 * - 5 fictitious villages "Desa Contoh <Kecamatan>" in Gianyar:
 *   - 4 with published projects (1 in_review, items within/above/no_reference; >= 2 item names in >= 3 villages)
 *   - 1 without any audit (Desa Contoh Payangan)
 */
final class PemdaSampleSeeder extends Seeder
{
    public function run(): void
    {
        $year = CarbonImmutable::now((string) config('sonar.display_timezone', 'Asia/Makassar'))->year;
        $regency = 'Gianyar';

        // 1. Ensure template village has a district
        Village::query()
            ->where('slug', config('sonar.demo.template_slug'))
            ->update(['district' => 'Gianyar']);

        // 2. Pemda accounts for Kabupaten Gianyar
        foreach (['pemda@gianyar.test', 'pemda@desa-contoh.test', 'pemda@desa-contoh'] as $pemdaEmail) {
            User::query()->updateOrCreate(
                ['email' => $pemdaEmail],
                [
                    'name' => 'Pemda Kabupaten Gianyar',
                    'role' => Role::Pemda,
                    'village_id' => null,
                    'regency' => $regency,
                    'password' => app()->isLocal() ? 'password' : null,
                ],
            );
        }

        $cementStandard = PriceStandard::query()
            ->where('regency', $regency)
            ->orderByDesc('year')
            ->first();

        $sampleVillages = [
            [
                'slug' => 'desa-contoh-sukawati',
                'name' => 'Desa Contoh Sukawati',
                'district' => 'Sukawati',
                'project_slug' => 'rabat-contoh-sukawati',
                'project_name' => 'Rabat Beton Gang Melati (Contoh)',
                'public_status' => PublicStatus::InReview,
                'items' => [
                    ['pos' => 1, 'name' => 'Semen Portland 50kg', 'vol' => '100', 'unit' => 'sak', 'price' => 88000, 'label' => PriceLabel::AboveStandard, 'over_pct' => 18, 'use_std' => true],
                    ['pos' => 2, 'name' => 'Paving Block 8 cm', 'vol' => '120', 'unit' => 'm2', 'price' => 115000, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                    ['pos' => 3, 'name' => 'Pipa PVC 3 inch', 'vol' => '40', 'unit' => 'btg', 'price' => 95000, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                    ['pos' => 4, 'name' => 'Cat Tembok 5 kg', 'vol' => '10', 'unit' => 'kaleng', 'price' => 145000, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                ],
            ],
            [
                'slug' => 'desa-contoh-ubud',
                'name' => 'Desa Contoh Ubud',
                'district' => 'Ubud',
                'project_slug' => 'saluran-contoh-ubud',
                'project_name' => 'Saluran Irigasi Subak (Contoh)',
                'public_status' => PublicStatus::None,
                'items' => [
                    ['pos' => 1, 'name' => 'Semen Portland 50kg', 'vol' => '80', 'unit' => 'sak', 'price' => 70000, 'label' => PriceLabel::WithinStandard, 'over_pct' => null, 'use_std' => true],
                    ['pos' => 2, 'name' => 'paving  block 8 cm', 'vol' => '90', 'unit' => 'm2', 'price' => 118000, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                    ['pos' => 3, 'name' => 'Pipa PVC 3 inch', 'vol' => '30', 'unit' => 'btg', 'price' => 96500, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                    ['pos' => 4, 'name' => 'Cat Tembok 5 kg', 'vol' => '8', 'unit' => 'kaleng', 'price' => 150000, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                ],
            ],
            [
                'slug' => 'desa-contoh-blahbatuh',
                'name' => 'Desa Contoh Blahbatuh',
                'district' => 'Blahbatuh',
                'project_slug' => 'jalan-contoh-blahbatuh',
                'project_name' => 'Pavingisasi Jalan Banjar (Contoh)',
                'public_status' => PublicStatus::None,
                'items' => [
                    ['pos' => 1, 'name' => 'Semen Portland 50kg', 'vol' => '60', 'unit' => 'sak', 'price' => 68000, 'label' => PriceLabel::WithinStandard, 'over_pct' => null, 'use_std' => true],
                    ['pos' => 2, 'name' => 'Paving Block 8 cm', 'vol' => '150', 'unit' => 'm2', 'price' => 122000, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                    ['pos' => 3, 'name' => 'Pipa PVC 3 inch', 'vol' => '25', 'unit' => 'btg', 'price' => 98000, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                ],
            ],
            [
                'slug' => 'desa-contoh-tampaksiring',
                'name' => 'Desa Contoh Tampaksiring',
                'district' => 'Tampaksiring',
                'project_slug' => 'balai-contoh-tampaksiring',
                'project_name' => 'Renovasi Balai Banjar (Contoh)',
                'public_status' => PublicStatus::None,
                'items' => [
                    ['pos' => 1, 'name' => 'Semen Portland 50kg', 'vol' => '50', 'unit' => 'sak', 'price' => 86000, 'label' => PriceLabel::AboveStandard, 'over_pct' => 15, 'use_std' => true],
                    ['pos' => 2, 'name' => 'Paving Block 8 cm', 'vol' => '80', 'unit' => 'm2', 'price' => 116000, 'label' => PriceLabel::NoReference, 'over_pct' => null, 'use_std' => false],
                ],
            ],
            [
                'slug' => 'desa-contoh-payangan',
                'name' => 'Desa Contoh Payangan',
                'district' => 'Payangan',
                'project_slug' => null,
                'project_name' => null,
                'public_status' => PublicStatus::None,
                'items' => [],
            ],
        ];

        $currentVillage = app(CurrentVillage::class);

        foreach ($sampleVillages as $spec) {
            $village = Village::query()->updateOrCreate(
                ['slug' => $spec['slug']],
                [
                    'name' => $spec['name'],
                    'regency' => $regency,
                    'district' => $spec['district'],
                    'is_demo' => false,
                ],
            );

            if ($spec['project_slug'] === null) {
                continue;
            }

            $currentVillage->set($village->id);

            $owner = User::query()->updateOrCreate(
                ['email' => "desa@{$spec['slug']}.test"],
                [
                    'name' => "Pemerintah {$spec['name']}",
                    'role' => Role::Desa,
                    'village_id' => $village->id,
                    'password' => null,
                ],
            );

            $totalRp = 0;
            foreach ($spec['items'] as $itemSpec) {
                $totalRp += (int) round(((float) $itemSpec['vol']) * $itemSpec['price']);
            }

            $audit = Audit::query()->updateOrCreate(
                [
                    'village_id' => $village->id,
                    'file_path' => "seed/pemda-{$spec['slug']}.pdf",
                ],
                [
                    'owner_id' => $owner->id,
                    'source' => 'demo_sample',
                    'status' => AuditStatus::Published,
                    'written_total_rp' => $totalRp,
                    'total_ack' => true,
                ],
            );

            foreach ($spec['items'] as $itemSpec) {
                $stdId = ($itemSpec['use_std'] && $cementStandard !== null) ? $cementStandard->id : null;
                $stdPrice = ($itemSpec['use_std'] && $cementStandard !== null) ? $cementStandard->price_rp : null;
                $amountRp = (int) round(((float) $itemSpec['vol']) * $itemSpec['price']);

                AuditItem::query()->updateOrCreate(
                    [
                        'audit_id' => $audit->id,
                        'position' => $itemSpec['pos'],
                    ],
                    [
                        'raw_name' => $itemSpec['name'],
                        'volume' => $itemSpec['vol'],
                        'unit' => $itemSpec['unit'],
                        'unit_price_rp' => $itemSpec['price'],
                        'amount_rp' => $amountRp,
                        'standard_id' => $stdId,
                        'standard_price_rp' => $stdPrice,
                        'label' => $itemSpec['label'],
                        'over_pct' => $itemSpec['over_pct'],
                        'diff_rp' => $stdPrice !== null ? max(0, ($itemSpec['price'] - $stdPrice) * (int) $itemSpec['vol']) : null,
                        'corrected' => true,
                    ],
                );
            }

            $project = Project::query()->updateOrCreate(
                ['audit_id' => $audit->id],
                [
                    'village_id' => $village->id,
                    'slug' => $spec['project_slug'],
                    'name' => $spec['project_name'],
                    'type' => ProjectType::RabatBeton,
                    'fund_source' => 'Dana Desa (DDS)',
                    'year' => $year,
                    'lat' => '-8.5321000',
                    'lng' => '115.3214000',
                    'progress_pct' => 45,
                    'public_status' => $spec['public_status'],
                    'published_at' => now(),
                ],
            );

            if ($spec['public_status'] === PublicStatus::InReview && $project->current_cycle_id === null) {
                $cycle = ReviewCycle::query()->create([
                    'project_id' => $project->id,
                    'opened_at' => now()->subDays(3),
                    'in_review_since' => now()->subDays(2),
                ]);
                $project->update(['current_cycle_id' => $cycle->id]);
            }
        }

        $currentVillage->clear();
    }
}
