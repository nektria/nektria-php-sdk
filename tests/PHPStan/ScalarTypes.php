<?php

declare(strict_types=1);

namespace Tests\PHPStan;

use Nektria\Util\ArrayDataFetcher;
use Nektria\Util\Validate;
use Nektria\Util\ValidateEach;
use Nektria\Util\ValidateOpt;

use function PHPStan\Testing\assertType;

/** Static checks run as part of composer check. */
final class ScalarTypes
{
    /** @param array<mixed> $values */
    public static function percentiles(mixed $value, ?float $optional, array $values): void
    {
        Validate::percentile($value);
        assertType('float<0.0, 1.0>|int<0, 1>', $value);
        ValidateOpt::percentile($optional);
        assertType('float<0.0, 1.0>|null', $optional);
        ValidateEach::percentile($values);
        assertType('array<int, float<0.0, 1.0>|int<0, 1>>', $values);
    }

    public static function readers(ArrayDataFetcher $data, int $min, float $max): void
    {
        assertType('int<min, -1>|null', $data->getNegativeInt('temperature'));
        assertType('int<0, max>', $data->retrieveNonNegativeInt('count'));
        assertType('int<min, 7>|null', $data->getRangeInt('day', $min, 7));
        assertType('array<int, int<2, 5>>', $data->retrieveRangeIntNList(max: 5, min: 2, field: 'days'));
        assertType('float<min, 0.0>', $data->retrieveNonPositiveFloat('debit'));
        assertType('float<0.5, max>|null', $data->getRangeFloat('price', 0.5, $max));
        assertType('array<int, float<-2.0, 1.5>>|null', $data->getRangeFloatNList('delta', -2, 1.5));
        assertType('float<0.0, 1.0>|null', $data->getPercentile('percentile'));
        assertType('float<0.0, 1.0>', $data->retrievePercentile('percentile'));
        assertType('array<int, float<0.0, 1.0>>|null', $data->getPercentileNList('percentiles'));
        assertType('array<int, float<0.0, 1.0>>', $data->retrievePercentileNList('percentiles'));
        assertType('string<0, 8>|null', $data->getMaxString('code', 8));
        assertType('string<2, max>', $data->retrieveMinString('name', 2));
        assertType('array<int, string<2, 2>>', $data->retrieveMinMaxStringNList('codes', 2, 2));
        assertType('email|null', $data->getEmail('email'));
        assertType('array<int, string<6, 256>>|null', $data->getPasswordNList('passwords'));
        assertType('array<int, Nektria\Dto\LocalClock>|null', $data->getLocalDateNList('targets'));
        assertType('array<int, Nektria\Dto\LocalClock>', $data->retrieveLocalDateNList('targets'));
    }

    /** @param array<mixed> $values */
    public static function validateEachBounds(array $values, float $min, float $max): void
    {
        $counts = $values;
        ValidateEach::rangeInt($counts, 1, 5);
        assertType('array<int, int<1, 5>>', $counts);

        $prices = $values;
        ValidateEach::rangeFloat($prices, -1.5, 2);
        assertType('array<int, float<-1.5, 2.0>>', $prices);

        $codes = $values;
        ValidateEach::minMaxString($codes, 2, 8);
        assertType('array<int, string<2, 8>>', $codes);

        ValidateEach::rangeFloat($values, $min, $max);
        assertType('array<int, float>', $values);
    }

    /**
     * @param nlist<float> $coordinates
     * @param nlist<string> $strings
     * @param nmatrix<string> $rows
     */
    public static function validateEachLists(array $coordinates, array $strings, array $rows): void
    {
        $latitudes = $coordinates;
        ValidateEach::latitude($latitudes);
        assertType('array<int, float<-90.0, 90.0>>', $latitudes);
        ValidateEach::longitude($coordinates);
        assertType('array<int, float<-180.0, 180.0>>', $coordinates);

        $roles = $strings;
        ValidateEach::role($roles);
        assertType('array<int, non-empty-string>', $roles);
        $dates = $strings;
        ValidateEach::date($dates);
        assertType('array<int, non-empty-string>', $dates);
        ValidateEach::inStringList($strings, ['created', 'changed']);
        assertType("array<int, 'changed'|'created'>", $strings);

        ValidateEach::minArrayLength($rows, 0);
        assertType('array<int, array<int, string>>', $rows);
        ValidateEach::minArrayLength($rows, 1);
        assertType('array<int, non-empty-array<int, string>>', $rows);
    }

    public static function validators(mixed $a, mixed $b, mixed $c, mixed $d): void
    {
        Validate::minInt($a, -3);
        Validate::maxInt($a, 0);
        assertType('int<-3, 0>', $a);
        ValidateOpt::rangeFloat(max: 2.5, value: $b, min: 1);
        assertType('float<1.0, 2.5>|null', $b);
        ValidateOpt::maxString($c, 256);
        ValidateOpt::minString($c, 6);
        assertType('string<6, 256>|null', $c);
        Validate::email($d);
        assertType('email', $d);
    }
}
