<?php

declare(strict_types=1);

namespace Nektria\Util;

use InvalidArgumentException;

use const PHP_FLOAT_MAX;
use const PHP_INT_MAX;

/** @internal Check the configuration even for missing fields and empty lists. */
final class Bounds
{
    public static function lengths(int $minLength = 0, int $maxLength = PHP_INT_MAX): void
    {
        if ($minLength < 0 || $minLength > $maxLength) {
            throw new InvalidArgumentException('Expected 0 <= minLength <= maxLength.');
        }
    }

    public static function numeric(
        int | float $min = -PHP_FLOAT_MAX,
        int | float $max = PHP_FLOAT_MAX,
    ): void {
        if (!is_finite($min) || !is_finite($max) || $min > $max) {
            throw new InvalidArgumentException('Expected finite bounds with min <= max.');
        }
    }
}
