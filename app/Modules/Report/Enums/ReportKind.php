<?php

declare(strict_types=1);

namespace App\Modules\Report\Enums;

enum ReportKind: string
{
    case Mismatch = 'mismatch';
    case Match = 'match';
    case Unmeasurable = 'unmeasurable';
    case NotFound = 'not_found';

    /** @return list<self> */
    public static function thresholdKinds(): array
    {
        return [self::Mismatch, self::NotFound];
    }

    public function countsTowardThreshold(): bool
    {
        return $this === self::Mismatch || $this === self::NotFound;
    }
}
