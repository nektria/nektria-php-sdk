<?php

declare(strict_types=1);

namespace Nektria\Util;

use InvalidArgumentException;

use function count;
use function is_int;

class ValidateEach
{
    /**
     * @param nlist<string> $values
     */
    public static function color(array $values): void
    {
        foreach ($values as $item) {
            Validate::color($item);
        }
    }

    /**
     * @param nlist<string> $values
     * @phpstan-assert =nlist<non-empty-string> $values
     */
    public static function date(array $values): void
    {
        foreach ($values as $item) {
            Validate::date($item);
        }
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<email> $values
     */
    public static function email(array $values): void
    {
        self::each($values, Validate::email(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<float> $values
     */
    public static function float(array $values): void
    {
        self::each($values, Validate::float(...));
    }

    /**
     * @param nlist<int>|nlist<float>|nlist<string> $values
     */
    public static function greaterOrEqualThan(array $values, int | float | string $limit): void
    {
        foreach ($values as $item) {
            Validate::greaterOrEqualThan($item, $limit);
        }
    }

    /**
     * @param nlist<int>|nlist<float>|nlist<string> $values
     */
    public static function greaterThan(array $values, int | float | string $limit): void
    {
        foreach ($values as $item) {
            Validate::greaterThan($item, $limit);
        }
    }

    /**
     * @template T of string
     * @param nlist<string> $values
     * @param nlist<T> $validValues
     * @phpstan-assert =nlist<T> $values
     */
    public static function inStringList(array $values, array $validValues): void
    {
        foreach ($values as $item) {
            Validate::inStringList($item, $validValues);
        }
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<int> $values
     */
    public static function int(array $values): void
    {
        self::each($values, Validate::int(...));
    }

    /**
     * @param nlist<float> $values
     * @phpstan-assert nlist<latitude> $values
     */
    public static function latitude(array $values): void
    {
        foreach ($values as $item) {
            Validate::latitude($item);
        }
    }

    /**
     * @param nlist<int>|nlist<float> $values
     */
    public static function lessThan(array $values, int | float $limit): void
    {
        foreach ($values as $item) {
            Validate::lessThan($item, $limit);
        }
    }

    /**
     * @param nlist<float> $values
     * @phpstan-assert nlist<longitude> $values
     */
    public static function longitude(array $values): void
    {
        foreach ($values as $item) {
            Validate::longitude($item);
        }
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<float> $values
     */
    public static function maxFloat(array $values, float $max): void
    {
        if (count($values) === 0) {
            Bounds::numeric(max: $max);
        }

        self::each($values, static fn (mixed $value) => Validate::maxFloat($value, $max));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<int> $values
     */
    public static function maxInt(array $values, int $max): void
    {
        self::each($values, static fn (mixed $value) => Validate::maxInt($value, $max));
    }

    /**
     * @param array<mixed> $values
     * @param non-negative-int $maxLength
     * @phpstan-assert nlist<string> $values
     */
    public static function maxString(array $values, int $maxLength): void
    {
        if (count($values) === 0) {
            Bounds::lengths(maxLength: $maxLength);
        }

        self::each($values, static fn (mixed $value) => Validate::maxString($value, $maxLength));
    }

    /**
     * @param nmatrix<mixed> $values
     * @phpstan-assert =($length is positive-int ? nlist<non-empty-array<int, mixed>> : nmatrix<mixed>) $values
     */
    public static function minArrayLength(array $values, int $length): void
    {
        foreach ($values as $item) {
            Validate::minArrayLength($item, $length);
        }
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<float> $values
     */
    public static function minFloat(array $values, float $min): void
    {
        if (count($values) === 0) {
            Bounds::numeric(min: $min);
        }

        self::each($values, static fn (mixed $value) => Validate::minFloat($value, $min));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<int> $values
     */
    public static function minInt(array $values, int $min): void
    {
        self::each($values, static fn (mixed $value) => Validate::minInt($value, $min));
    }

    /**
     * @param array<mixed> $values
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     * @phpstan-assert nlist<string> $values
     */
    public static function minMaxString(array $values, int $minLength, int $maxLength): void
    {
        if (count($values) === 0) {
            Bounds::lengths($minLength, $maxLength);
        }

        self::each($values, static fn (mixed $value) => Validate::minMaxString($value, $minLength, $maxLength));
    }

    /**
     * @param array<mixed> $values
     * @param non-negative-int $minLength
     * @phpstan-assert nlist<string> $values
     */
    public static function minString(array $values, int $minLength): void
    {
        if (count($values) === 0) {
            Bounds::lengths(minLength: $minLength);
        }

        self::each($values, static fn (mixed $value) => Validate::minString($value, $minLength));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<negative-float> $values
     */
    public static function negativeFloat(array $values): void
    {
        self::each($values, Validate::negativeFloat(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<negative-int> $values
     */
    public static function negativeInt(array $values): void
    {
        self::each($values, Validate::negativeInt(...));
    }

    /**
     * @template T
     * @param array<array<T>> $values
     * @phpstan-assert nlist<nmap<T>> $values
     */
    public static function nMap(array $values): void
    {
        self::each($values, Validate::nMap(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<non-empty-string> $values
     */
    public static function nonEmptyString(array $values): void
    {
        self::each($values, Validate::nonEmptyString(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<non-negative-float> $values
     */
    public static function nonNegativeFloat(array $values): void
    {
        self::each($values, Validate::nonNegativeFloat(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<non-negative-int> $values
     */
    public static function nonNegativeInt(array $values): void
    {
        self::each($values, Validate::nonNegativeInt(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<non-positive-float> $values
     */
    public static function nonPositiveFloat(array $values): void
    {
        self::each($values, Validate::nonPositiveFloat(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<non-positive-int> $values
     */
    public static function nonPositiveInt(array $values): void
    {
        self::each($values, Validate::nonPositiveInt(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<string<6, 256>> $values
     */
    public static function password(array $values): void
    {
        self::each($values, Validate::password(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<int<0, 1>|float<0, 1>> $values
     */
    public static function percentile(array $values): void
    {
        self::each($values, Validate::percentile(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<positive-float> $values
     */
    public static function positiveFloat(array $values): void
    {
        self::each($values, Validate::positiveFloat(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<positive-int> $values
     */
    public static function positiveInt(array $values): void
    {
        self::each($values, Validate::positiveInt(...));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<float> $values
     */
    public static function rangeFloat(array $values, float $min, float $max): void
    {
        if (count($values) === 0) {
            Bounds::numeric($min, $max);
        }

        self::each($values, static fn (mixed $value) => Validate::rangeFloat($value, $min, $max));
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<int> $values
     */
    public static function rangeInt(array $values, int $min, int $max): void
    {
        if (count($values) === 0) {
            Bounds::numeric($min, $max);
        }

        self::each($values, static fn (mixed $value) => Validate::rangeInt($value, $min, $max));
    }

    /**
     * @param nlist<string> $values
     */
    public static function regexp(array $values, string $regexp): void
    {
        foreach ($values as $item) {
            Validate::regexp($item, $regexp);
        }
    }

    /**
     * @param nlist<string> $values
     * @phpstan-assert =nlist<non-empty-string> $values
     */
    public static function role(array $values): void
    {
        foreach ($values as $item) {
            Validate::role($item);
        }
    }

    /**
     * @param array<mixed> $values
     * @phpstan-assert nlist<string> $values
     */
    public static function string(array $values): void
    {
        self::each($values, Validate::string(...));
    }

    /**
     * @param nlist<string> $values
     */
    public static function time(array $values): void
    {
        foreach ($values as $item) {
            Validate::time($item);
        }
    }

    /**
     * @param nlist<string> $values
     * @phpstan-assert =nlist<non-empty-string> $values
     */
    public static function timezone(array $values): void
    {
        foreach ($values as $item) {
            Validate::timezone($item);
        }
    }

    /**
     * @param nlist<string> $values
     * @phpstan-assert nlist<uuid> $values
     */
    public static function uuid4(array $values): void
    {
        foreach ($values as $item) {
            Validate::uuid4($item);
        }
    }

    /**
     * @param array<mixed> $values
     * @param callable(mixed): void $validate
     */
    private static function each(array $values, callable $validate): void
    {
        foreach ($values as $key => $value) {
            if (!is_int($key)) {
                throw new InvalidArgumentException('Expected an array with integer keys.');
            }

            $validate($value);
        }
    }
}
