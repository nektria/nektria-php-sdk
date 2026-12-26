<?php

declare(strict_types=1);

namespace Nektria\Util;

use InvalidArgumentException;
use Nektria\Dto\Clock;
use Nektria\Dto\LocalClock;
use Nektria\Exception\MissingFieldRequiredToCreateClassException;
use Nektria\Exception\NektriaException;
use Nektria\Service\RoleManager;
use RuntimeException;
use Throwable;

use function count;
use function in_array;
use function is_float;
use function is_int;
use function is_string;
use function mb_strlen;

use const FILTER_VALIDATE_EMAIL;
use const PHP_INT_MAX;

class Validate
{
    public static function classFieldReturnsNotNull(string $className, string $name, mixed $field): void
    {
        if ($field === null) {
            throw new MissingFieldRequiredToCreateClassException($className, $name);
        }
    }

    /**
     * @param nlist<string> $fields
     */
    public static function classFieldsReturnsNotNull(object $object, string $className, array $fields): void
    {
        foreach ($fields as $field) {
            self::checkClassFieldReturnsNotNull($object, $className, $field);
        }
    }

    public static function color(string $value): void
    {
        if (preg_match('/#([a-f0-9]{3}){1,2}\b/i', $value) === false) {
            throw new InvalidArgumentException("Invalid color '{$value}'");
        }
    }

    public static function date(string $date): void
    {
        $parsed = Clock::fromString($date);

        if ($parsed->dateString() !== $date) {
            throw new InvalidArgumentException("Invalid date '{$date}'.");
        }
    }

    /** @phpstan-assert email $value */
    public static function email(mixed $value): void
    {
        self::string($value);
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Expected a valid email address.');
        }
    }

    /** @phpstan-assert float $value */
    public static function float(mixed $value): void
    {
        if (!is_float($value) || !is_finite($value)) {
            throw new InvalidArgumentException('Expected a finite float.');
        }
    }

    public static function greaterOrEqualThan(
        int | float | string $number,
        int | float | string $limit,
        ?string $message = null,
    ): void {
        if (is_float($number) && is_nan($number)) {
            throw new InvalidArgumentException($message ?? 'Expected a number.');
        }

        $message ??= "Invalid '{$number}', must be greater than {$limit}.";
        if ((string) $number < (string) $limit) {
            throw new InvalidArgumentException($message);
        }
    }

    public static function greaterThan(
        int | float | string $number,
        int | float | string $limit,
        ?string $message = null,
    ): void {
        if (is_float($number) && is_nan($number)) {
            throw new InvalidArgumentException($message ?? 'Expected a number.');
        }

        $message ??= "Invalid '{$number}', must be greater than {$limit}.";
        if ((string) $number <= (string) $limit) {
            throw new InvalidArgumentException($message);
        }
    }

    /**
     * @param nlist<string> $values
     */
    public static function inStringList(string $value, array $values): void
    {
        if (!in_array($value, $values, true)) {
            $validValues = implode(', ', $values);

            throw new InvalidArgumentException("Invalid value '{$value}', valid values are '{$validValues}'");
        }
    }

    /** @phpstan-assert int $value */
    public static function int(mixed $value): void
    {
        if (!is_int($value)) {
            throw new InvalidArgumentException('Expected an integer.');
        }
    }

    /** @phpstan-assert latitude $value */
    public static function latitude(float $value): void
    {
        if (!is_finite($value) || $value < -90.0 || $value > 90.0) {
            throw new InvalidArgumentException('Expected a latitude between -90 and 90.');
        }
    }

    public static function lessOrEqualThan(int | float $number, int | float $limit): void
    {
        if ($number > $limit) {
            throw new InvalidArgumentException("Invalid '{$number}', must be less than {$limit}.");
        }
    }

    public static function lessThan(int | float $number, int | float $limit): void
    {
        if ($number >= $limit) {
            throw new InvalidArgumentException("Invalid '{$number}', must be less than {$limit}.");
        }
    }

    /** @phpstan-assert longitude $value */
    public static function longitude(float $value): void
    {
        if (!is_finite($value) || $value < -180.0 || $value > 180.0) {
            throw new InvalidArgumentException('Expected a longitude between -180 and 180.');
        }
    }

    public static function maxFloat(mixed $value, float $max): void
    {
        Bounds::numeric(max: $max);
        self::float($value);
        if ($value > $max) {
            throw new InvalidArgumentException("Expected a float at most {$max}.");
        }
    }

    public static function maxInt(mixed $value, int $max): void
    {
        self::int($value);
        if ($value > $max) {
            throw new InvalidArgumentException("Expected an integer at most {$max}.");
        }
    }

    /** @param non-negative-int $maxLength */
    public static function maxString(mixed $value, int $maxLength): void
    {
        self::minMaxString($value, 0, $maxLength);
    }

    /**
     * @param nlist<mixed> $list
     */
    public static function minArrayLength(array $list, int $length): void
    {
        if (count($list) < $length) {
            throw new InvalidArgumentException("Invalid list, must be be at least {$length} long.");
        }
    }

    public static function minFloat(mixed $value, float $min): void
    {
        Bounds::numeric(min: $min);
        self::float($value);
        if ($value < $min) {
            throw new InvalidArgumentException("Expected a float at least {$min}.");
        }
    }

    public static function minInt(mixed $value, int $min): void
    {
        self::int($value);
        if ($value < $min) {
            throw new InvalidArgumentException("Expected an integer at least {$min}.");
        }
    }

    /**
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     */
    public static function minMaxString(mixed $value, int $minLength, int $maxLength): void
    {
        Bounds::lengths($minLength, $maxLength);
        self::string($value);
        $size = mb_strlen($value, 'UTF-8');
        if ($size < $minLength) {
            throw new InvalidArgumentException("Expected a string of at least {$minLength} characters.");
        }
        if ($size > $maxLength) {
            throw new InvalidArgumentException("Expected a string of at most {$maxLength} characters.");
        }
    }

    /** @param non-negative-int $minLength */
    public static function minString(mixed $value, int $minLength): void
    {
        self::minMaxString($value, $minLength, PHP_INT_MAX);
    }

    /** @phpstan-assert negative-float $value */
    public static function negativeFloat(mixed $value): void
    {
        self::float($value);
        if ($value >= 0.0) {
            throw new InvalidArgumentException('Expected a float less than zero.');
        }
    }

    /** @phpstan-assert negative-int $value */
    public static function negativeInt(mixed $value): void
    {
        self::maxInt($value, -1);
    }

    /**
     * @template T
     * @param array<T> $values
     * @phpstan-assert nmap<T> $values
     */
    public static function nMap(array $values): void
    {
        foreach ($values as $key => $_) {
            if (!is_string($key) || $key === '') {
                throw new InvalidArgumentException('Expected an array with non-empty string keys.');
            }
        }
    }

    /** @phpstan-assert non-empty-string $value */
    public static function nonEmptyString(mixed $value): void
    {
        self::string($value);
        if ($value === '') {
            throw new InvalidArgumentException('Expected a non-empty string.');
        }
    }

    /** @phpstan-assert non-negative-float $value */
    public static function nonNegativeFloat(mixed $value): void
    {
        self::minFloat($value, 0.0);
    }

    /** @phpstan-assert non-negative-int $value */
    public static function nonNegativeInt(mixed $value): void
    {
        self::minInt($value, 0);
    }

    /** @phpstan-assert non-positive-float $value */
    public static function nonPositiveFloat(mixed $value): void
    {
        self::maxFloat($value, 0.0);
    }

    /** @phpstan-assert non-positive-int $value */
    public static function nonPositiveInt(mixed $value): void
    {
        self::maxInt($value, 0);
    }

    public static function pagination(int $page, int $maxResults): void
    {
        if (($maxResults < 1 || $maxResults >= 1000) && $maxResults !== 9999) {
            throw new InvalidArgumentException("The field 'maxResults' must be greater than 0 and less than 1000.");
        }

        if ($page < 1) {
            throw new InvalidArgumentException("The field 'page' must be greater than 0.");
        }
    }

    /** @phpstan-assert string<6, 256> $value */
    public static function password(mixed $value): void
    {
        self::minMaxString($value, 6, 256);
    }

    /** @phpstan-assert int<0, 1>|float<0, 1> $value */
    public static function percentile(mixed $value): void
    {
        if (is_int($value)) {
            self::rangeInt($value, 0, 1);

            return;
        }

        self::rangeFloat($value, 0.0, 1.0);
    }

    /** @phpstan-assert positive-float $value */
    public static function positiveFloat(mixed $value): void
    {
        self::float($value);
        if ($value <= 0.0) {
            throw new InvalidArgumentException('Expected a float greater than zero.');
        }
    }

    /** @phpstan-assert positive-int $value */
    public static function positiveInt(mixed $value): void
    {
        self::minInt($value, 1);
    }

    public static function rangeFloat(mixed $value, float $min, float $max): void
    {
        Bounds::numeric($min, $max);
        self::float($value);
        if ($value < $min || $value > $max) {
            throw new InvalidArgumentException("Expected a float between {$min} and {$max}.");
        }
    }

    public static function rangeInt(mixed $value, int $min, int $max): void
    {
        Bounds::numeric($min, $max);
        self::int($value);
        if ($value < $min || $value > $max) {
            throw new InvalidArgumentException("Expected an integer between {$min} and {$max}.");
        }
    }

    public static function regexp(string $value, string $regexp): void
    {
        if (preg_match($regexp, $value) !== 1) {
            throw new InvalidArgumentException("Invalid string '{$value}', does not match with '{$regexp}'.");
        }
    }

    public static function role(string $role): void
    {
        self::inStringList($role, (new RoleManager())->roles());
    }

    public static function sameDay(Clock | LocalClock $start, Clock | LocalClock $end): void
    {
        if ($start::class !== $end::class) {
            throw new NektriaException('start and end must be the same class');
        }

        if ($start->dateString() !== $end->dateString()) {
            throw new InvalidArgumentException('Invalid timeRange, startTime and endTime must be in the same day');
        }
    }

    /** @phpstan-assert string $value */
    public static function string(mixed $value): void
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException('Expected a string.');
        }
    }

    public static function time(string $time): void
    {
        if (preg_match('/^([0-1]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time) === false) {
            throw new InvalidArgumentException("Invalid time '{$time}'.");
        }
    }

    public static function timeRange(Clock | LocalClock $start, Clock | LocalClock $end): void
    {
        if ($start::class !== $end::class) {
            throw new NektriaException('start and end must be the same class');
        }

        if ($start->timestamp() > $end->timestamp()) {
            throw new InvalidArgumentException('Invalid timeRange, endTime must be after startTime');
        }
    }

    /** @phpstan-assert =non-empty-string $value */
    public static function timezone(string $value): void
    {
        try {
            self::nonEmptyString($value);
            Clock::now()->setTimezone($value);
        } catch (Throwable $e) {
            throw new InvalidArgumentException("Invalid canonical timezone '{$value}'", $e->getCode(), $e);
        }
    }

    public static function uuid4(string $id): void
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id) !== 1) {
            throw new InvalidArgumentException("Invalid uuid '{$id}'.");
        }
    }

    private static function checkClassFieldReturnsNotNull(object $object, string $className, string $field): void
    {
        if (method_exists($object, $field)) {
            try {
                /* @phpstan-ignore-next-line */
                if ($object->{$field}() === null) {
                    throw new MissingFieldRequiredToCreateClassException($className, $field);
                }
            } catch (Throwable $e) {
                if ($e instanceof MissingFieldRequiredToCreateClassException) {
                    throw $e;
                }

                throw new RuntimeException("{$className} does not implements {$field}()");
            }
        } elseif (property_exists($object, $field)) {
            /* @phpstan-ignore-next-line */
            if ($object->{$field} === null) {
                throw new MissingFieldRequiredToCreateClassException($className, $field);
            }
        } else {
            throw new RuntimeException("{$className} does not implements {$field}()");
        }
    }

    private static function respectsDocPattern(string $givenString, string $pattern): bool
    {
        return preg_match($pattern, strtoupper($givenString)) !== false;
    }
}
