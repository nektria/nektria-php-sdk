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
use function mb_strlen;

use const FILTER_VALIDATE_EMAIL;

class Validate
{
    public const int DEFAULT_MAX_STRING_LENGTH = 256;

    // dates

    public static function classFieldReturnsNotNull(string $className, string $name, mixed $field): void
    {
        if ($field === null) {
            throw new MissingFieldRequiredToCreateClassException($className, $name);
        }
    }

    // numbers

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

    // Strings

    public static function email(string $value): void
    {
        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(
                "Invalid email '{$value}'.",
            );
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

    /** @phpstan-assert latitude $value */
    public static function latitude(float $value): void
    {
        if (!is_finite($value) || $value < -90.0 || $value > 90.0) {
            throw new InvalidArgumentException('Expected a latitude between -90 and 90.');
        }
    }

    public static function lengthRange(int $minLength, int $maxLength): void
    {
        if ($minLength < 0 || $maxLength < $minLength) {
            throw new InvalidArgumentException('Expected 0 <= minLength <= maxLength.');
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

    public static function maxLength(string $value, int $length): void
    {
        if (mb_strlen($value, 'UTF-8') > $length) {
            throw new InvalidArgumentException(
                "Invalid string '{$value}', must be as maximum {$length} characters long.",
            );
        }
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

    /**
     * @param non-negative-int $length
     * @param non-negative-int $maxLength
     */
    public static function minLength(
        string $value,
        int $length,
        int $maxLength = self::DEFAULT_MAX_STRING_LENGTH,
    ): void {
        self::lengthRange($length, $maxLength);
        $size = mb_strlen($value, 'UTF-8');
        if ($size < $length || $size > $maxLength) {
            throw new InvalidArgumentException("Expected a string of {$length} to {$maxLength} characters.");
        }
    }

    /** @phpstan-assert non-negative-int|non-negative-float $number */
    public static function naturalNumber(int | float $number): void
    {
        if ($number < 0 || is_nan($number)) {
            throw new InvalidArgumentException('Expected a non-negative number.');
        }
    }

    /** @phpstan-assert non-empty-string $value */
    public static function notEmpty(string $value): void
    {
        if ($value === '') {
            throw new InvalidArgumentException("Invalid string '{$value}', must not be empty.");
        }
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

    public static function percentileNumber(int | float $number): void
    {
        if ($number < 0 || $number > 1) {
            throw new InvalidArgumentException("Invalid percentile number '{$number}', must be >= 0 and <= 1.");
        }
    }

    public static function regexp(string $value, string $regexp): void
    {
        if (preg_match($regexp, $value) !== 1) {
            throw new InvalidArgumentException("Invalid string '{$value}', does not match with '{$regexp}'.");
        }
    }

    // times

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
            self::notEmpty($value);
            Clock::now()->setTimezone($value);
        } catch (Throwable $e) {
            throw new InvalidArgumentException("Invalid canonical timezone '{$value}'", $e->getCode(), $e);
        }
    }

    // classes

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
