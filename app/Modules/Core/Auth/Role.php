<?php

declare(strict_types=1);

namespace App\Modules\Core\Auth;

enum Role: string
{
    case Desa = 'desa';
    case Bpd = 'bpd';
    case Warga = 'warga';
    case Pemda = 'pemda';

    /** Desa and BPD belong to exactly one village; warga and pemda do not (C3, DP1). */
    public function belongsToVillage(): bool
    {
        return $this === self::Desa || $this === self::Bpd;
    }
}
