<?php

declare(strict_types=1);

namespace App\Modules\Pemda\Actions;

use App\Modules\Core\Auth\User;
use App\Modules\Core\Village\Village;
use Illuminate\Database\Eloquent\Builder;

/**
 * Single gateway for Pemda cross-village queries (PRD Pemda DP2 & §6.5).
 *
 * Returns non-demo villages in the Pemda user's regency, plus the session's own demo clone
 * when the user is a demo Pemda account (DP10). Never returns villages from another regency
 * or another visitor's demo clone.
 */
final class RegencyVillages
{
    /**
     * @return Builder<Village>
     */
    public function for(User $pemda): Builder
    {
        if ($pemda->regency === null || trim($pemda->regency) === '') {
            return Village::query()->whereRaw('1 = 0');
        }

        return Village::query()
            ->where('regency', $pemda->regency)
            ->where(static function (Builder $query) use ($pemda): void {
                $query->where('is_demo', false)
                    ->when($pemda->village_id !== null, static fn (Builder $q): Builder => $q->orWhere('id', $pemda->village_id));
            });
    }
}
