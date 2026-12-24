<?php

declare(strict_types=1);

namespace Nektria\Util;

use function count;

class ValidateEach
{
    // dates

    /**
     * @param nlist<string> $values
     */
    public static function color(array $values): void
    {
        foreach ($values as $item) {
            Validate::color($item);
        }
    }

    // numbers

    /**
     * @param nlist<string> $values
     */
    public static function date(array $values): void
    {
        foreach ($values as $item) {
            Validate::date($item);
        }
    }

    /**
     * @param nlist<string> $values
     */
    public static function email(array $values): void
    {
        foreach ($values as $item) {
            Validate::email($item);
        }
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
     * @param nlist<string> $values
     * @param nlist<string> $validValues
     */
    public static function inStringList(array $values, array $validValues): void
    {
        foreach ($values as $item) {
            Validate::inStringList($item, $validValues);
        }
    }

    /**
     * @param nlist<float> $values
     */
    public static function latitude(array $values): void
    {
        foreach ($values as $item) {
            Validate::latitude($item);
        }
    }

    // Strings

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
     */
    public static function longitude(array $values): void
    {
        foreach ($values as $item) {
            Validate::longitude($item);
        }
    }

    /**
     * @param nlist<string> $values
     */
    public static function maxLength(array $values, int $length): void
    {
        foreach ($values as $item) {
            Validate::maxLength($item, $length);
        }
    }

    /**
     * @param nmatrix<mixed> $values
     */
    public static function minArrayLength(array $values, int $length): void
    {
        foreach ($values as $item) {
            Validate::minArrayLength($item, $length);
        }
    }

    /**
     * @param nlist<string> $values
     * @param non-negative-int $length
     * @param non-negative-int $maxLength
     */
    public static function minLength(
        array $values,
        int $length,
        int $maxLength = Validate::DEFAULT_MAX_STRING_LENGTH,
    ): void {
        if (count($values) === 0) {
            Validate::lengthRange($length, $maxLength);
        }

        foreach ($values as $item) {
            Validate::minLength($item, $length, $maxLength);
        }
    }

    /**
     * @param nlist<int>|nlist<float> $values
     */
    public static function naturalNumber(array $values): void
    {
        foreach ($values as $item) {
            Validate::naturalNumber($item);
        }
    }

    /**
     * @param nlist<string> $values
     * @phpstan-assert nlist<non-empty-string> $values
     */
    public static function notEmpty(array $values): void
    {
        foreach ($values as $item) {
            Validate::notEmpty($item);
        }
    }

    // coordinates

    /**
     * @param nlist<int>|nlist<float> $values
     */
    public static function percentileNumber(array $values): void
    {
        foreach ($values as $item) {
            Validate::percentileNumber($item);
        }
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
     */
    public static function role(array $values): void
    {
        foreach ($values as $item) {
            Validate::role($item);
        }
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

    // times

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
}
