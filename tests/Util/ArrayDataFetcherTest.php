<?php

declare(strict_types=1);

namespace Tests\Util;

use InvalidArgumentException;
use Nektria\Exception\InvalidRequestParamException;
use Nektria\Exception\MissingRequestParamException;
use Nektria\Util\ArrayDataFetcher;
use Nektria\Util\Validate;
use Nektria\Util\ValidateEach;
use Nektria\Util\ValidateOpt;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;

use const INF;
use const NAN;

final class ArrayDataFetcherTest extends TestCase
{
    /** @return nlist<array{string, nlist<int|float>, int|float|string, mixed}> */
    public static function cases(): array
    {
        return [
            ['Int', [], 2, 1.5],
            ['PositiveInt', [], 1, 0],
            ['NonPositiveInt', [], 0, 1],
            ['NegativeInt', [], -1, 0],
            ['NonNegativeInt', [], 0, -1],
            ['MinInt', [4], 4, 3],
            ['MaxInt', [-2], -2, -1],
            ['RangeInt', [-2, 4], 4, -3],
            ['Float', [], 2.0, NAN],
            ['PositiveFloat', [], 0.5, 0.0],
            ['NonPositiveFloat', [], 0.0, 0.1],
            ['NegativeFloat', [], -0.5, -0.0],
            ['NonNegativeFloat', [], 0.0, -0.1],
            ['MinFloat', [1.5], 1.5, 1.49],
            ['MaxFloat', [-0.5], -0.5, -0.49],
            ['RangeFloat', [-1.5, 3.5], -1.5, 3.51],
            ['Percentile', [], 0.0, -0.01],
            ['Percentile', [], 1.0, 1.01],
            ['String', [], '', 42],
            ['NonEmptyString', [], '0', ''],
            ['MinString', [2], str_repeat('á', 300), 'á'],
            ['MaxString', [3], 'día', 'días'],
            ['MinMaxString', [2, 3], '😀ñ', 'hola'],
            ['Email', [], 'test+tag@example.org', 'test@'],
            ['Password', [], str_repeat('ñ', 256), str_repeat('ñ', 257)],
        ];
    }

    /**
     * @param nlist<int|float> $bounds
     */
    #[DataProvider('cases')]
    public function testReadersAndValidators(string $kind, array $bounds, mixed $valid, mixed $invalid): void
    {
        $data = new ArrayDataFetcher([
            'one' => $valid,
            'many' => [1 => $valid, 5 => $valid],
            'bad' => $invalid,
            'nested' => ['items' => [$valid, $invalid]],
            'empty' => [],
            'null' => null,
        ]);

        $validate = self::checkedCallable(Validate::class, lcfirst($kind));
        $validateOpt = self::checkedCallable(ValidateOpt::class, lcfirst($kind));
        $validateEach = self::checkedCallable(ValidateEach::class, lcfirst($kind));
        $validate($valid, ...$bounds);
        $validateOpt($valid, ...$bounds);
        $validateOpt(null, ...$bounds);
        $validateEach([1 => $valid, 5 => $valid], ...$bounds);
        self::rejects(InvalidArgumentException::class, static fn () => $validate($invalid, ...$bounds));
        self::rejects(InvalidArgumentException::class, static fn () => $validateOpt($invalid, ...$bounds));
        self::rejects(InvalidArgumentException::class, static fn () => $validateEach([$valid, $invalid], ...$bounds));

        foreach (['get', 'retrieve'] as $prefix) {
            $reader = self::checkedCallable($data, $prefix . $kind);
            $list = self::checkedCallable($data, $prefix . $kind . 'NList');
            self::assertSame($valid, $reader('one', ...$bounds));
            self::assertSame([1 => $valid, 5 => $valid], $list('many', ...$bounds));
            self::assertSame([], $list('empty', ...$bounds));
            self::rejects(InvalidRequestParamException::class, static fn () => $reader('bad', ...$bounds), 'bad');
            self::rejects(InvalidRequestParamException::class, static fn () => $list('nested.items', ...$bounds), 'nested.items.1');
            foreach ([$reader, $list] as $method) {
                foreach (['null', 'absent'] as $field) {
                    if ($prefix === 'get') {
                        self::assertNull($method($field, ...$bounds));
                    } else {
                        self::rejects(MissingRequestParamException::class, static fn () => $method($field, ...$bounds), $field);
                    }
                }
            }
        }
    }

    public function testNumericInputAndInclusiveRanges(): void
    {
        $data = new ArrayDataFetcher([
            'numbers' => [3, 3.0, '3'],
            'prices' => ['-1.2', 2, '2.5'],
            'percentiles' => [0, '0.5', 0.95, 1],
            'empty' => '',
            'text' => '  true  ',
            'numericText' => '0123',
        ]);

        self::assertSame([3, 3, 3], $data->getRangeIntNList('numbers', 3, 3));
        self::assertSame([3.0, 3.0, 3.0], $data->retrieveRangeFloatNList('numbers', 3, 3));
        self::assertSame([-1.2, 2.0, 2.5], $data->getRangeFloatNList('prices', -1.2, 2.5));
        self::assertSame([0.0, 0.5, 0.95, 1.0], $data->retrievePercentileNList('percentiles'));
        self::assertSame('', $data->getMinMaxString('empty', 0, 0));
        self::assertSame('true', $data->getString('text'));
        self::assertSame('0123', $data->getString('numericText'));
        self::assertSame('abcdef', (new ArrayDataFetcher(['p' => 'abcdef']))->getPassword('p'));
    }

    public function testLiteralStringsStayStrings(): void
    {
        $strings = ['true', 'false', 'null', '0', '0123'];
        $data = new ArrayDataFetcher(['items' => $strings]);
        self::assertSame($strings, $data->retrieveStringNList('items'));
        self::assertTrue($data->retrieveBool('items.0'));
        self::assertFalse($data->retrieveBool('items.1'));
    }

    public function testLocalDateNList(): void
    {
        $data = new ArrayDataFetcher([
            'targets' => [2 => '2024-02-29', 5 => '2024-03-01'],
            'empty' => [],
            'null' => null,
            'nested' => ['targets' => ['2024-03-01', 'not-a-date']],
            'incomplete' => [null],
        ]);

        $targets = [
            2 => $data->retrieveLocalDate('targets.2'),
            5 => $data->retrieveLocalDate('targets.5'),
        ];
        self::assertEquals($targets, $data->getLocalDateNList('targets'));
        self::assertEquals($targets, $data->retrieveLocalDateNList('targets'));
        self::assertSame([], $data->retrieveLocalDateNList('empty'));
        foreach (['absent', 'null'] as $field) {
            self::assertNull($data->getLocalDateNList($field));
            self::rejects(MissingRequestParamException::class, static fn () => $data->retrieveLocalDateNList($field), $field);
        }
        self::rejects(InvalidRequestParamException::class, static fn () => $data->getLocalDateNList('nested.targets'), 'nested.targets.1');
        self::rejects(MissingRequestParamException::class, static fn () => $data->getLocalDateNList('incomplete'), 'incomplete.0');
    }

    public function testPercentileValidation(): void
    {
        $validate = self::checkedCallable(Validate::class, 'percentile');
        $validateOpt = self::checkedCallable(ValidateOpt::class, 'percentile');
        $validateEach = self::checkedCallable(ValidateEach::class, 'percentile');
        $validate(0);
        $validateOpt(1);
        $validateEach([0, 0.95, 1]);

        foreach ([-1, 2, '0.5', true, NAN, INF, -INF] as $invalid) {
            self::rejects(InvalidArgumentException::class, static fn () => $validate($invalid));
            self::rejects(InvalidArgumentException::class, static fn () => $validateOpt($invalid));
            self::rejects(InvalidArgumentException::class, static fn () => $validateEach([0.5, $invalid]));
        }
        self::rejects(InvalidArgumentException::class, static fn () => $validate(null));
        self::rejects(InvalidArgumentException::class, static fn () => $validateEach([null]));
        self::rejects(InvalidArgumentException::class, static fn () => $validateEach(['key' => 0.5]));
    }

    public function testRejectsInvalidTypesAndValues(): void
    {
        foreach ([NAN, INF, -INF, '1e999', true, [], 'not numeric'] as $bad) {
            $data = new ArrayDataFetcher(['number' => $bad]);
            self::rejects(InvalidRequestParamException::class, static fn () => $data->getFloat('number'));
        }
        foreach ([23, 0.2, true, false, []] as $bad) {
            $data = new ArrayDataFetcher(['text' => $bad]);
            self::rejects(InvalidRequestParamException::class, static fn () => $data->getString('text'));
        }
        $data = new ArrayDataFetcher(['map' => ['id' => 1], 'nulls' => [1, null], 'short' => 'abcde']);
        self::rejects(InvalidRequestParamException::class, static fn () => $data->getIntNList('map'));
        self::rejects(MissingRequestParamException::class, static fn () => $data->getIntNList('nulls'), 'nulls.1');
        self::rejects(InvalidRequestParamException::class, static fn () => $data->getPassword('short'), 'short');
    }

    public function testInvalidBoundsAreRejectedBeforeReadingValues(): void
    {
        $data = new ArrayDataFetcher(['empty' => []]);
        foreach ([
            ['RangeInt', [3, 2]],
            ['RangeFloat', [3, 2]],
            ['MinMaxString', [3, 2]],
            ['MinString', [-1]],
            ['MaxString', [-1]],
            ['MinFloat', [-INF]],
            ['MaxFloat', [INF]],
            ['RangeFloat', [0, NAN]],
        ] as [$kind, $bounds]) {
            $validateOpt = self::checkedCallable(ValidateOpt::class, lcfirst($kind));
            $validateEach = self::checkedCallable(ValidateEach::class, lcfirst($kind));
            $reader = self::checkedCallable($data, 'get' . $kind);
            $list = self::checkedCallable($data, 'get' . $kind . 'NList');
            self::rejects(InvalidArgumentException::class, static fn () => $reader('absent', ...$bounds));
            self::rejects(InvalidArgumentException::class, static fn () => $list('empty', ...$bounds));
            self::rejects(InvalidArgumentException::class, static fn () => $validateOpt(null, ...$bounds));
            self::rejects(InvalidArgumentException::class, static fn () => $validateEach([], ...$bounds));
        }
    }

    /** @param class-string|object $target */
    private static function checkedCallable(string | object $target, string $name): callable
    {
        $callable = [$target, $name];
        self::assertIsCallable($callable);

        return $callable;
    }

    /** @param class-string<Throwable> $exception */
    private static function rejects(string $exception, callable $call, ?string $field = null): void
    {
        try {
            $call();
        } catch (Throwable $error) {
            self::assertInstanceOf($exception, $error);
            if ($field !== null) {
                self::assertStringContainsString("'{$field}'", $error->getMessage());
            }

            return;
        }

        self::fail("Expected {$exception}.");
    }
}
