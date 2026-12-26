<?php

declare(strict_types=1);

namespace Tests\PHPStan;

use Nektria\Util\ArrayDataFetcher;
use Nektria\Util\Validate;
use Nektria\Util\ValidateEach;

use function PHPStan\Testing\assertType;

final class NMapTypes
{
    /**
     * @param array<int> $values
     * @param array<array<bool>> $rows
     */
    public static function check(ArrayDataFetcher $data, array $values, array $rows): void
    {
        assertType('array<non-empty-string, mixed>|null', $data->getNMap('metadata'));
        assertType('array<non-empty-string, bool|float|int|string|null>', $data->retrieveScalarNMap('filters'));

        Validate::nMap($values);
        assertType('array<non-empty-string, int>', $values);
        ValidateEach::nMap($rows);
        assertType('array<int, array<non-empty-string, bool>>', $rows);
    }
}
