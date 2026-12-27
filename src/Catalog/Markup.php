<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Catalog;

use HiTechCloud\Reseller\Exception\ResellerException;

/**
 * Selling price = round(cost * multiplier + fixed). Example: multiplier 1.2 and fixed 0 adds 20%.
 * Rounding: "none", "integer", or a positive step such as 1000 (round up to the next 1,000 VND).
 */
final class Markup
{
    public function __construct(
        public readonly float $multiplier = 1.0,
        public readonly float $fixed = 0.0,
        public readonly string $rounding = 'integer',
    ) {
        if ($multiplier <= 0) {
            throw new ResellerException('Markup multiplier must be greater than 0.');
        }
        if ($rounding !== 'none' && $rounding !== 'integer' && !(is_numeric($rounding) && (float) $rounding > 0)) {
            throw new ResellerException('Rounding must be "none", "integer" or a positive step (e.g. 1000).');
        }
    }

    public function apply(float $cost): float
    {
        if ($cost <= 0) {
            return 0.0;
        }
        $price = $cost * $this->multiplier + $this->fixed;
        if ($this->rounding === 'none') {
            return round($price, 2);
        }
        if ($this->rounding === 'integer') {
            return (float) ceil($price - 1e-9);
        }
        $step = (float) $this->rounding;

        return ceil($price / $step - 1e-9) * $step;
    }
}
