<?php

declare(strict_types=1);

namespace Nektria\Util;

readonly class ValidateOpt
{
    public static function color(?string $value): void
    {
        if ($value !== null) {
            Validate::color($value);
        }
    }

    public static function date(?string $date): void
    {
        if ($date !== null) {
            Validate::date($date);
        }
    }

    /** @phpstan-assert email|null $value */
    public static function email(mixed $value): void
    {
        if ($value !== null) {
            Validate::email($value);
        }
    }

    /** @phpstan-assert float|null $value */
    public static function float(mixed $value): void
    {
        if ($value !== null) {
            Validate::float($value);
        }
    }

    public static function greaterOrEqualThan(int | float | null $number, int | float $limit): void
    {
        if ($number !== null) {
            Validate::greaterOrEqualThan($number, $limit);
        }
    }

    public static function greaterThan(int | float | null $number, int | float $limit): void
    {
        if ($number !== null) {
            Validate::greaterThan($number, $limit);
        }
    }

    /**
     * @param nlist<string> $validValues
     */
    public static function inStringList(?string $value, array $validValues): void
    {
        if ($value !== null) {
            Validate::inStringList($value, $validValues);
        }
    }

    /** @phpstan-assert int|null $value */
    public static function int(mixed $value): void
    {
        if ($value !== null) {
            Validate::int($value);
        }
    }

    /** @phpstan-assert latitude|null $value */
    public static function latitude(?float $value): void
    {
        if ($value !== null) {
            Validate::latitude($value);
        }
    }

    public static function lessOrEqualThan(int | float | null $number, int | float $limit): void
    {
        if ($number !== null) {
            Validate::lessOrEqualThan($number, $limit);
        }
    }

    public static function lessThan(int | float | null $number, int | float $limit): void
    {
        if ($number !== null) {
            Validate::lessThan($number, $limit);
        }
    }

    /** @phpstan-assert longitude|null $value */
    public static function longitude(?float $value): void
    {
        if ($value !== null) {
            Validate::longitude($value);
        }
    }

    public static function maxFloat(mixed $value, float $max): void
    {
        if ($value === null) {
            Bounds::numeric(max: $max);

            return;
        }

        Validate::maxFloat($value, $max);
    }

    public static function maxInt(mixed $value, int $max): void
    {
        if ($value !== null) {
            Validate::maxInt($value, $max);
        }
    }

    /** @param non-negative-int $maxLength */
    public static function maxString(mixed $value, int $maxLength): void
    {
        if ($value === null) {
            Bounds::lengths(maxLength: $maxLength);

            return;
        }

        Validate::maxString($value, $maxLength);
    }

    /**
     * @param nlist<mixed>|null $list
     */
    public static function minArrayLength(?array $list, int $length): void
    {
        if ($list !== null) {
            Validate::minArrayLength($list, $length);
        }
    }

    public static function minFloat(mixed $value, float $min): void
    {
        if ($value === null) {
            Bounds::numeric(min: $min);

            return;
        }

        Validate::minFloat($value, $min);
    }

    public static function minInt(mixed $value, int $min): void
    {
        if ($value !== null) {
            Validate::minInt($value, $min);
        }
    }

    /**
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     */
    public static function minMaxString(mixed $value, int $minLength, int $maxLength): void
    {
        if ($value === null) {
            Bounds::lengths($minLength, $maxLength);

            return;
        }

        Validate::minMaxString($value, $minLength, $maxLength);
    }

    /** @param non-negative-int $minLength */
    public static function minString(mixed $value, int $minLength): void
    {
        if ($value === null) {
            Bounds::lengths(minLength: $minLength);

            return;
        }

        Validate::minString($value, $minLength);
    }

    /** @phpstan-assert negative-float|null $value */
    public static function negativeFloat(mixed $value): void
    {
        if ($value !== null) {
            Validate::negativeFloat($value);
        }
    }

    /** @phpstan-assert negative-int|null $value */
    public static function negativeInt(mixed $value): void
    {
        if ($value !== null) {
            Validate::negativeInt($value);
        }
    }

    /** @phpstan-assert non-empty-string|null $value */
    public static function nonEmptyString(mixed $value): void
    {
        if ($value !== null) {
            Validate::nonEmptyString($value);
        }
    }

    /** @phpstan-assert non-negative-float|null $value */
    public static function nonNegativeFloat(mixed $value): void
    {
        if ($value !== null) {
            Validate::nonNegativeFloat($value);
        }
    }

    /** @phpstan-assert non-negative-int|null $value */
    public static function nonNegativeInt(mixed $value): void
    {
        if ($value !== null) {
            Validate::nonNegativeInt($value);
        }
    }

    /** @phpstan-assert non-positive-float|null $value */
    public static function nonPositiveFloat(mixed $value): void
    {
        if ($value !== null) {
            Validate::nonPositiveFloat($value);
        }
    }

    /** @phpstan-assert non-positive-int|null $value */
    public static function nonPositiveInt(mixed $value): void
    {
        if ($value !== null) {
            Validate::nonPositiveInt($value);
        }
    }

    public static function pagination(?int $page, ?int $maxResults): void
    {
        Validate::pagination($page ?? 1, $maxResults ?? 1);
    }

    /** @phpstan-assert string<6, 256>|null $value */
    public static function password(mixed $value): void
    {
        if ($value !== null) {
            Validate::password($value);
        }
    }

    /** @phpstan-assert int<0, 1>|float<0, 1>|null $value */
    public static function percentile(mixed $value): void
    {
        if ($value !== null) {
            Validate::percentile($value);
        }
    }

    /** @phpstan-assert positive-float|null $value */
    public static function positiveFloat(mixed $value): void
    {
        if ($value !== null) {
            Validate::positiveFloat($value);
        }
    }

    /** @phpstan-assert positive-int|null $value */
    public static function positiveInt(mixed $value): void
    {
        if ($value !== null) {
            Validate::positiveInt($value);
        }
    }

    public static function rangeFloat(mixed $value, float $min, float $max): void
    {
        if ($value === null) {
            Bounds::numeric($min, $max);

            return;
        }

        Validate::rangeFloat($value, $min, $max);
    }

    public static function rangeInt(mixed $value, int $min, int $max): void
    {
        if ($value === null) {
            Bounds::numeric($min, $max);

            return;
        }

        Validate::rangeInt($value, $min, $max);
    }

    public static function regexp(?string $value, string $regexp): void
    {
        if ($value !== null) {
            Validate::regexp($value, $regexp);
        }
    }

    public static function role(?string $value): void
    {
        if ($value !== null) {
            Validate::role($value);
        }
    }

    /** @phpstan-assert string|null $value */
    public static function string(mixed $value): void
    {
        if ($value !== null) {
            Validate::string($value);
        }
    }

    public static function time(?string $time): void
    {
        if ($time !== null) {
            Validate::time($time);
        }
    }

    /** @phpstan-assert =non-empty-string|null $value */
    public static function timezone(?string $value): void
    {
        if ($value !== null) {
            Validate::timezone($value);
        }
    }

    public static function uuid4(?string $value): void
    {
        if ($value !== null) {
            Validate::uuid4($value);
        }
    }
}
