<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Catalog;

/** Billing cycle codes used by my.hitechcloud.vn. */
final class Cycle
{
    /** cycle code => months */
    public const MONTHS = ['m' => 1, 'q' => 3, 's' => 6, 'a' => 12, 'b' => 24, 't' => 36, 'p4' => 48, 'p5' => 60];

    public static function months(string $code): ?int
    {
        return self::MONTHS[$code] ?? null;
    }

    public static function fromMonths(int $months): ?string
    {
        $flip = array_flip(self::MONTHS);

        return $flip[$months] ?? null;
    }

    /** Converts "Monthly", "Annually", "m", "a", "1 year"... into a code; null when unknown. */
    public static function normalize(string $value): ?string
    {
        $v = strtolower(trim($value));
        if (isset(self::MONTHS[$v])) {
            return $v;
        }
        $names = [
            'monthly' => 'm', 'month' => 'm', 'quarterly' => 'q', 'semi-annually' => 's', 'semiannually' => 's',
            'annually' => 'a', 'yearly' => 'a', 'year' => 'a', 'biennially' => 'b', 'triennially' => 't',
            'quadrennially' => 'p4', 'quinquennially' => 'p5',
        ];

        return $names[$v] ?? null;
    }
}
