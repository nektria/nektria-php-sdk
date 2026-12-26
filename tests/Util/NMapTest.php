<?php

declare(strict_types=1);

namespace Tests\Util;

use InvalidArgumentException;
use Nektria\Exception\InvalidRequestParamException;
use Nektria\Util\ArrayDataFetcher;
use Nektria\Util\ValidateEach;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class NMapTest extends TestCase
{
    public function testOnlyTopLevelKeysMustBeNonEmptyStrings(): void
    {
        $values = ['label' => '', 'missing' => null, 'nested' => ['' => 1, 2 => false]];
        $data = new ArrayDataFetcher(['values' => $values, 'empty' => []]);

        self::assertSame($values, $data->retrieveNMap('values'));
        self::assertSame([], $data->retrieveNMap('empty'));
        self::assertSame([], $data->retrieveScalarNMap('empty'));
        self::assertNull($data->getNMap('absent'));
    }

    #[TestWith([''])]
    #[TestWith([0])]
    public function testInvalidMapKey(string | int $key): void
    {
        $data = new ArrayDataFetcher(['values' => ['valid' => 1, $key => null]]);

        $this->expectException(InvalidRequestParamException::class);
        $data->getNMap('values');
    }

    #[TestWith([''])]
    #[TestWith([0])]
    public function testInvalidScalarMapKey(string | int $key): void
    {
        $data = new ArrayDataFetcher(['values' => [$key => 'value']]);

        $this->expectException(InvalidRequestParamException::class);
        $data->retrieveScalarNMap('values');
    }

    public function testEmptyMetadataKey(): void
    {
        $data = new ArrayDataFetcher(['metadata' => ['' => true]]);

        $this->expectException(InvalidRequestParamException::class);
        $data->getMetadata('metadata');
    }

    public function testEveryMapInAListIsChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ValidateEach::nMap([['label' => 'ok'], ['' => 'invalid']]);
    }
}
