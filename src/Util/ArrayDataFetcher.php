<?php

declare(strict_types=1);

namespace Nektria\Util;

use InvalidArgumentException;
use Nektria\Dto\Address;
use Nektria\Dto\Clock;
use Nektria\Dto\LocalClock;
use Nektria\Dto\Metadata;
use Nektria\Dto\Pagination;
use Nektria\Exception\InvalidRequestParamException;
use Nektria\Exception\MissingRequestParamException;
use Throwable;

use function count;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_scalar;
use function is_string;
use function mb_strlen;

use const PHP_INT_MAX;
use const PHP_INT_MIN;

readonly class ArrayDataFetcher
{
    public const int DEFAULT_MAX_STRING_LENGTH = 256;

    public const string INVALID_ADDRESS = 'Calle vacia -1';

    /**
     * @param nmap<mixed> $data
     */
    public function __construct(protected readonly array $data) {}

    /**
     * @return nmap<mixed>
     */
    public function data(): array
    {
        return $this->data;
    }

    /** @param non-empty-string $field */
    public function getAddress(string $field): ?Address
    {
        if (!$this->hasField($field)) {
            return null;
        }

        $latitude = $this->getLatitude("{$field}.latitude");
        $longitude = $this->getLongitude("{$field}.longitude");

        if (
            $latitude === null
            || $longitude === null
            || $latitude === 0.0
            || $longitude === 0.0
        ) {
            $latitude = 0.0;
            $longitude = 0.0;
        }

        $addressLine1 = $this->retrieveString("{$field}.addressLine1");

        return new Address(
            addressLine1: $addressLine1 === '' ? self::INVALID_ADDRESS : $addressLine1,
            addressLine2: $this->getString("{$field}.addressLine2") ?? '',
            elevator: $this->getBool("{$field}.elevator") ?? true,
            postalCode: $this->retrieveNonEmptyString("{$field}.postalCode"),
            city: $this->retrieveString("{$field}.city"),
            countryCode: $this->retrieveLimitedString("{$field}.countryCode", 2, 2),
            latitude: $latitude,
            longitude: $longitude,
        );
    }

    /**
     * @param non-empty-string $field
     * @return array<mixed>|null
     */
    public function getArray(string $field): ?array
    {
        $value = $this->getValue($field);

        if ($value === null) {
            return null;
        }

        if (!is_array($value)) {
            throw new InvalidRequestParamException($field, 'array');
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function getBool(string $field): ?bool
    {
        $value = $this->getValue($field);

        if ($value === null) {
            return null;
        }

        if ($value === 'true' || $value === 'false') {
            return $value === 'true';
        }

        if (is_bool($value)) {
            return $value;
        }

        throw new InvalidRequestParamException($field, 'bool');
    }

    /** @param non-empty-string $field */
    public function getClock(string $field): ?Clock
    {
        $value = $this->getValue($field);

        if ($value === null) {
            return null;
        }

        try {
            return Clock::fromString($value)->setTimezone('UTC');
        } catch (Throwable) {
            throw new InvalidRequestParamException($field, 'datetime');
        }
    }

    /**
     * @param non-empty-string $field
     * @param non-empty-string $timezone
     */
    public function getClockAsLocal(string $field, string $timezone): ?Clock
    {
        $value = $this->getClock($field);

        return $value?->replaceTimezone($timezone)->removeTimeZone();
    }

    /**
     * @param non-empty-string $field
     * @param non-empty-string $timezone
     */
    public function getClockFromLocal(string $field, string $timezone): ?Clock
    {
        $value = $this->getLocalClock($field);

        if ($value === null) {
            return null;
        }

        return $value->toUTC($timezone);
    }

    /** @param non-empty-string $field */
    public function getClockTz(string $field): ?Clock
    {
        return $this->getClock($field);
    }

    /**
     * @param non-empty-string $field
     * @return array{latitude, longitude}|null
     */
    public function getCoordinates(string $field): ?array
    {
        if ($this->hasField($field)) {
            return [
                $this->retrieveLatitude("{$field}.latitude"),
                $this->retrieveLongitude("{$field}.longitude"),
            ];
        }

        return null;
    }

    /** @param non-empty-string $field */
    public function getDate(string $field): ?Clock
    {
        return $this->getClock($field);
    }

    /** @param non-empty-string $field */
    public function getFloat(string $field): ?float
    {
        $value = $this->getValue($field);

        if ($value === null) {
            return null;
        }

        if (!is_numeric($value)) {
            throw new InvalidRequestParamException($field, 'float');
        }

        return (float) $value;
    }

    /**
     * @param non-empty-string $field
     * @return uuid|null
     */
    public function getId(string $field): ?string
    {
        $val = $this->getString($field);

        ValidateOpt::uuid4($val);

        return $val;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<uuid>|null
     */
    public function getIdNList(string $field): ?array
    {
        if (!$this->hasField($field)) {
            return null;
        }

        $ids = [];
        $length = $this->retrieveLength($field);
        for ($i = 0; $i < $length; ++$i) {
            $ids[] = $this->retrieveId("{$field}.{$i}");
        }

        return $ids;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<string>|null
     */
    public function getIdsCSV(string $field): ?array
    {
        $value = $this->getString($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        if ($value === '') {
            return [];
        }

        return explode(',', $value);
    }

    /** @param non-empty-string $field */
    public function getInt(string $field): ?int
    {
        $value = $this->getValue($field);

        if ($value === null || is_int($value)) {
            return $value;
        }

        if (is_float($value) && $value >= PHP_INT_MIN && $value < PHP_INT_MAX && floor($value) === $value) {
            return (int) $value;
        }

        if (!is_string($value) || (string) (int) $value !== $value) {
            throw new InvalidRequestParamException($field, 'int');
        }

        return (int) $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>|null
     */
    public function getIntNList(string $field): ?array
    {
        if (!$this->hasField($field)) {
            return null;
        }

        $ret = [];
        $length = $this->retrieveLength($field);
        for ($i = 0; $i < $length; ++$i) {
            $ret[] = $this->retrieveInt("{$field}.{$i}");
        }

        return $ret;
    }

    /**
     * @param non-empty-string $field
     * @return latitude|null
     */
    public function getLatitude(string $field): ?float
    {
        $value = $this->getFloat($field);

        try {
            ValidateOpt::latitude($value);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, 'a latitude between -90 and 90');
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function getLength(string $field): int
    {
        $fieldParts = explode('.', $field);
        $currentValue = $this->data[$fieldParts[0]] ?? null;
        $length = count($fieldParts);

        if ($length === 1) {
            if ($currentValue === null) {
                return 0;
            }

            if (!is_array($currentValue)) {
                return 0;
            }

            return count($currentValue);
        }

        if (!is_array($currentValue)) {
            return 0;
        }

        for ($i = 1; $i < $length; ++$i) {
            $part = $fieldParts[$i];
            $currentValue = $currentValue[$part] ?? null;

            if (!is_array($currentValue)) {
                return 0;
            }

            if ($i === $length - 1) {
                return count($currentValue);
            }
        }

        return 0;
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     */
    public function getLimitedString(
        string $field,
        int $minLength,
        int $maxLength = self::DEFAULT_MAX_STRING_LENGTH,
    ): ?string {
        self::validateLengthRange($minLength, $maxLength);
        $value = $this->getString($field);
        if ($value === null) {
            return null;
        }

        $length = mb_strlen($value, 'UTF-8');
        if ($length < $minLength || $length > $maxLength) {
            throw new InvalidRequestParamException($field, "a string of {$minLength} to {$maxLength} characters");
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function getLocalClock(string $field): ?LocalClock
    {
        $value = $this->getValue($field);

        if ($value === null) {
            return null;
        }

        try {
            return LocalClock::fromString($value)->setTimezone('UTC');
        } catch (Throwable) {
            throw new InvalidRequestParamException($field, 'datetime');
        }
    }

    /** @param non-empty-string $field */
    public function getLocalDate(string $field): ?LocalClock
    {
        return $this->getLocalClock($field);
    }

    /**
     * @param non-empty-string $field
     * @return longitude|null
     */
    public function getLongitude(string $field): ?float
    {
        $value = $this->getFloat($field);

        try {
            ValidateOpt::longitude($value);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, 'a longitude between -180 and 180');
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function getMetadata(string $field): ?Metadata
    {
        /** @var nmap<mixed>|null $value */
        $value = $this->getArray($field);

        if ($value === null) {
            return null;
        }

        return new Metadata($value);
    }

    /**
     * @param non-empty-string $field
     * @return non-negative-float|null
     */
    public function getNaturalFloat(string $field): ?float
    {
        $value = $this->getFloat($field);
        if ($value !== null && (!is_finite($value) || $value < 0.0)) {
            throw new InvalidRequestParamException($field, 'a non-negative float');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return non-negative-int|null
     */
    public function getNaturalInt(string $field): ?int
    {
        $value = $this->getInt($field);
        if ($value !== null && $value < 0) {
            throw new InvalidRequestParamException($field, 'a non-negative integer');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return non-empty-string|null
     */
    public function getNonEmptyString(string $field): ?string
    {
        $value = $this->getString($field);
        if ($value === '') {
            throw new InvalidRequestParamException($field, 'a non-empty string');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-empty-string>|null
     */
    public function getNonEmptyStringNList(string $field): ?array
    {
        if (!$this->hasField($field)) {
            return null;
        }

        $strings = [];
        $length = $this->retrieveLength($field);
        for ($i = 0; $i < $length; ++$i) {
            $strings[] = $this->retrieveNonEmptyString("{$field}.{$i}");
        }

        return $strings;
    }

    /**
     * @param non-empty-string $field
     * @return positive-float|null
     */
    public function getPositiveFloat(string $field): ?float
    {
        $value = $this->getFloat($field);
        if ($value !== null && (!is_finite($value) || $value <= 0.0)) {
            throw new InvalidRequestParamException($field, 'a positive float');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return positive-int|null
     */
    public function getPositiveInt(string $field): ?int
    {
        $value = $this->getInt($field);
        if ($value !== null && $value <= 0) {
            throw new InvalidRequestParamException($field, 'a positive integer');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nmap<scalar|null>|null
     */
    public function getScalarNMap(string $field): ?array
    {
        $values = $this->getArray($field);
        if ($values === null) {
            return null;
        }

        $map = [];
        foreach ($values as $key => $value) {
            if (!is_string($key)) {
                throw new InvalidRequestParamException($field, 'an array with string keys');
            }

            if ($value !== null && !is_scalar($value)) {
                throw new InvalidRequestParamException("{$field}.{$key}", 'a scalar value or null');
            }

            $map[$key] = $value;
        }

        return $map;
    }

    /** @param non-empty-string $field */
    public function getString(string $field): ?string
    {
        $value = $this->getValue($field);

        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidRequestParamException($field, 'string');
        }

        return StringUtil::trim($value);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<string>|null
     */
    public function getStringNList(string $field): ?array
    {
        if (!$this->hasField($field)) {
            return null;
        }

        $ret = [];
        $length = $this->retrieveLength($field);
        for ($i = 0; $i < $length; ++$i) {
            $ret[] = $this->retrieveString("{$field}.{$i}");
        }

        return $ret;
    }

    /** @param non-empty-string $field */
    public function hasField(string $field): bool
    {
        return $this->getValue($field) !== null;
    }

    /** @param non-empty-string $field */
    public function retrieveAddress(string $field): Address
    {
        $value = $this->getAddress($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return array<mixed>
     */
    public function retrieveArray(string $field): array
    {
        $value = $this->getArray($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function retrieveBool(string $field): bool
    {
        $value = $this->getBool($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function retrieveClock(string $field): Clock
    {
        $value = $this->getClock($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @param non-empty-string $timezone
     */
    public function retrieveClockFromLocal(string $field, string $timezone): Clock
    {
        $value = $this->getClockFromLocal($field, $timezone);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function retrieveClockTz(string $field): Clock
    {
        return $this->retrieveClock($field);
    }

    /** @param non-empty-string $field */
    public function retrieveDate(string $field): Clock
    {
        return $this->retrieveClock($field);
    }

    /** @param non-empty-string $field */
    public function retrieveFloat(string $field): float
    {
        $value = $this->getFloat($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return uuid
     */
    public function retrieveId(string $field): string
    {
        $value = $this->retrieveString($field);

        Validate::uuid4($value);

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<uuid>
     */
    public function retrieveIdNList(string $field): array
    {
        return $this->getIdNList($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<string>
     */
    public function retrieveIdsCSV(string $field): array
    {
        $value = $this->getIdsCSV($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function retrieveInt(string $field): int
    {
        $value = $this->getInt($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>
     */
    public function retrieveIntNList(string $field): array
    {
        $value = $this->getIntNList($field);
        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return latitude
     */
    public function retrieveLatitude(string $field): float
    {
        return $this->getLatitude($field) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveLength(string $field): int
    {
        $fieldParts = explode('.', $field);
        $currentValue = $this->data[$fieldParts[0]] ?? null;
        $length = count($fieldParts);
        $acummulative = $fieldParts[0];

        if ($length === 1) {
            if ($currentValue === null) {
                throw new MissingRequestParamException($field);
            }

            if (!is_array($currentValue)) {
                throw new InvalidRequestParamException($acummulative, 'array');
            }

            return count($currentValue);
        }

        if (!is_array($currentValue)) {
            if (is_numeric($fieldParts[1])) {
                throw new InvalidRequestParamException($acummulative, 'array');
            }

            throw new InvalidRequestParamException($acummulative, 'object');
        }

        for ($i = 1; $i < $length; ++$i) {
            $part = $fieldParts[$i];
            $acummulative .= ".{$part}";

            $currentValue = $currentValue[$part] ?? null;

            if ($i === $length - 1) {
                if (!is_array($currentValue)) {
                    throw new InvalidRequestParamException($acummulative, 'array');
                }

                return count($currentValue);
            }

            if (!is_array($currentValue)) {
                if (is_numeric($fieldParts[$i + 1])) {
                    throw new InvalidRequestParamException($acummulative, 'array');
                }

                throw new InvalidRequestParamException($acummulative, 'object');
            }
        }

        return 0;
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     */
    public function retrieveLimitedString(
        string $field,
        int $minLength,
        int $maxLength = self::DEFAULT_MAX_STRING_LENGTH,
    ): string {
        return $this->getLimitedString(
            $field,
            $minLength,
            $maxLength,
        ) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveLocalClock(string $field): LocalClock
    {
        $value = $this->getLocalClock($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /** @param non-empty-string $field */
    public function retrieveLocalDate(string $field): LocalClock
    {
        $value = $this->getLocalClock($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return longitude
     */
    public function retrieveLongitude(string $field): float
    {
        return $this->getLongitude($field) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveMetadata(string $field): Metadata
    {
        $value = $this->getMetadata($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return non-negative-float
     */
    public function retrieveNaturalFloat(string $field): float
    {
        return $this->getNaturalFloat($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return non-negative-int
     */
    public function retrieveNaturalInt(string $field): int
    {
        return $this->getNaturalInt($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return non-empty-string
     */
    public function retrieveNonEmptyString(string $field): string
    {
        return $this->getNonEmptyString($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-empty-string>
     */
    public function retrieveNonEmptyStringNList(string $field): array
    {
        return $this->getNonEmptyStringNList($field) ?? throw new MissingRequestParamException($field);
    }

    public function retrievePagination(): Pagination
    {
        return new Pagination(
            page: $this->getPositiveInt('page') ?? 1,
            maxResults: min(1000, $this->getPositiveInt('maxResults') ?? 100),
        );
    }

    /**
     * @param non-empty-string $field
     * @return positive-float
     */
    public function retrievePositiveFloat(string $field): float
    {
        return $this->getPositiveFloat($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return positive-int
     */
    public function retrievePositiveInt(string $field): int
    {
        return $this->getPositiveInt($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nmap<scalar|null>
     */
    public function retrieveScalarNMap(string $field): array
    {
        return $this->getScalarNMap($field) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveString(string $field): string
    {
        $value = $this->getString($field);

        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<string>
     */
    public function retrieveStringNList(string $field): array
    {
        $value = $this->getStringNList($field);
        if ($value === null) {
            throw new MissingRequestParamException($field);
        }

        return $value;
    }

    /** @param non-empty-string $field */
    protected function getValue(string $field): mixed
    {
        if (!str_contains($field, '.')) {
            $value = $this->data[$field] ?? null;

            if ($value === null) {
                return null;
            }

            if (is_string($value)) {
                $value = StringUtil::trim($value);
            }

            if ($value === 'null') {
                return null;
            }

            if ($value === 'true') {
                return true;
            }

            if ($value === 'false') {
                return false;
            }

            return $value;
        }

        $fieldParts = explode('.', $field);
        $currentValue = $this->data[$fieldParts[0]] ?? null;
        $length = count($fieldParts);

        if (!is_array($currentValue)) {
            return null;
        }

        for ($i = 1; $i < $length; ++$i) {
            $part = $fieldParts[$i];

            if ($i === ($length - 1)) {
                $value = $currentValue[$part] ?? null;

                if ($value === null) {
                    return null;
                }

                if (is_string($value)) {
                    $value = StringUtil::trim($value);
                }

                if ($value === 'null') {
                    return null;
                }

                if ($value === 'true') {
                    return true;
                }

                if ($value === 'false') {
                    return false;
                }

                return $value;
            }

            $currentValue = $currentValue[$part] ?? null;

            if (!is_array($currentValue)) {
                return null;
            }
        }

        return null;
    }

    private static function validateLengthRange(int $minLength, int $maxLength): void
    {
        if ($minLength < 0 || $maxLength < $minLength) {
            throw new InvalidArgumentException('Expected 0 <= minLength <= maxLength.');
        }
    }
}
