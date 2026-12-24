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

use const PHP_INT_MAX;
use const PHP_INT_MIN;

readonly class ArrayDataFetcher
{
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
            countryCode: $this->retrieveMinMaxString("{$field}.countryCode", 2, 2),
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

    /**
     * @param non-empty-string $field
     * @return email|null
     */
    public function getEmail(string $field): ?string
    {
        $value = $this->getString($field);

        try {
            ValidateOpt::email($value);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, 'a valid email address');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<email>|null
     */
    public function getEmailNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveEmail(...));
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

        $number = (float) $value;
        if (!is_finite($number)) {
            throw new InvalidRequestParamException($field, 'a finite float');
        }

        return $number;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float>|null
     */
    public function getFloatNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveFloat(...));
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
        return $this->readNList($field, $this->retrieveId(...));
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
        return $this->readNList($field, $this->retrieveInt(...));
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
        $value = $this->getRawValue($field);

        return is_array($value) ? count($value) : 0;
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
     * @return nlist<LocalClock>|null
     */
    public function getLocalDateNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveLocalDate(...));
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
    public function getMaxFloat(string $field, float $max): ?float
    {
        Bounds::numeric(max: $max);
        $value = $this->getFloat($field);

        try {
            ValidateOpt::maxFloat($value, $max);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "a float less than or equal to {$max}");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float>|null
     */
    public function getMaxFloatNList(string $field, float $max): ?array
    {
        Bounds::numeric(max: $max);

        return $this->readNList($field, fn (string $key) => $this->retrieveMaxFloat($key, $max));
    }

    /** @param non-empty-string $field */
    public function getMaxInt(string $field, int $max): ?int
    {
        $value = $this->getInt($field);

        try {
            ValidateOpt::maxInt($value, $max);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "an integer less than or equal to {$max}");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>|null
     */
    public function getMaxIntNList(string $field, int $max): ?array
    {
        return $this->readNList($field, fn (string $key) => $this->retrieveMaxInt($key, $max));
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $maxLength
     */
    public function getMaxString(string $field, int $maxLength): ?string
    {
        Bounds::lengths(maxLength: $maxLength);
        $value = $this->getString($field);

        try {
            ValidateOpt::maxString($value, $maxLength);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "a string of at most {$maxLength} characters");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $maxLength
     * @return nlist<string>|null
     */
    public function getMaxStringNList(string $field, int $maxLength): ?array
    {
        Bounds::lengths(maxLength: $maxLength);

        return $this->readNList($field, fn (string $key) => $this->retrieveMaxString($key, $maxLength));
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

    /** @param non-empty-string $field */
    public function getMinFloat(string $field, float $min): ?float
    {
        Bounds::numeric(min: $min);
        $value = $this->getFloat($field);

        try {
            ValidateOpt::minFloat($value, $min);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "a float greater than or equal to {$min}");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float>|null
     */
    public function getMinFloatNList(string $field, float $min): ?array
    {
        Bounds::numeric(min: $min);

        return $this->readNList($field, fn (string $key) => $this->retrieveMinFloat($key, $min));
    }

    /** @param non-empty-string $field */
    public function getMinInt(string $field, int $min): ?int
    {
        $value = $this->getInt($field);

        try {
            ValidateOpt::minInt($value, $min);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "an integer greater than or equal to {$min}");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>|null
     */
    public function getMinIntNList(string $field, int $min): ?array
    {
        return $this->readNList($field, fn (string $key) => $this->retrieveMinInt($key, $min));
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     */
    public function getMinMaxString(string $field, int $minLength, int $maxLength): ?string
    {
        Bounds::lengths($minLength, $maxLength);
        $value = $this->getString($field);

        try {
            ValidateOpt::minMaxString($value, $minLength, $maxLength);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "a string of {$minLength} to {$maxLength} characters");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     * @return nlist<string>|null
     */
    public function getMinMaxStringNList(string $field, int $minLength, int $maxLength): ?array
    {
        Bounds::lengths($minLength, $maxLength);

        return $this->readNList($field, fn (string $key) => $this->retrieveMinMaxString($key, $minLength, $maxLength));
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     */
    public function getMinString(string $field, int $minLength): ?string
    {
        Bounds::lengths(minLength: $minLength);
        $value = $this->getString($field);

        try {
            ValidateOpt::minString($value, $minLength);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "a string of at least {$minLength} characters");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     * @return nlist<string>|null
     */
    public function getMinStringNList(string $field, int $minLength): ?array
    {
        Bounds::lengths(minLength: $minLength);

        return $this->readNList($field, fn (string $key) => $this->retrieveMinString($key, $minLength));
    }

    /**
     * @param non-empty-string $field
     * @return negative-float|null
     */
    public function getNegativeFloat(string $field): ?float
    {
        $value = $this->getFloat($field);

        try {
            ValidateOpt::negativeFloat($value);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, 'a negative float');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<negative-float>|null
     */
    public function getNegativeFloatNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveNegativeFloat(...));
    }

    /**
     * @param non-empty-string $field
     * @return negative-int|null
     */
    public function getNegativeInt(string $field): ?int
    {
        return $this->getMaxInt($field, -1);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<negative-int>|null
     */
    public function getNegativeIntNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveNegativeInt(...));
    }

    /**
     * @param non-empty-string $field
     * @return nmap<mixed>|null
     */
    public function getNMap(string $field): ?array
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

            $map[$key] = $value;
        }

        return $map;
    }

    /**
     * @param non-empty-string $field
     * @return non-empty-string|null
     */
    public function getNonEmptyString(string $field): ?string
    {
        $value = $this->getString($field);

        try {
            ValidateOpt::nonEmptyString($value);
        } catch (InvalidArgumentException) {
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
        return $this->readNList($field, $this->retrieveNonEmptyString(...));
    }

    /**
     * @param non-empty-string $field
     * @return non-negative-float|null
     */
    public function getNonNegativeFloat(string $field): ?float
    {
        return $this->getMinFloat($field, 0.0);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-negative-float>|null
     */
    public function getNonNegativeFloatNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveNonNegativeFloat(...));
    }

    /**
     * @param non-empty-string $field
     * @return non-negative-int|null
     */
    public function getNonNegativeInt(string $field): ?int
    {
        return $this->getMinInt($field, 0);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-negative-int>|null
     */
    public function getNonNegativeIntNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveNonNegativeInt(...));
    }

    /**
     * @param non-empty-string $field
     * @return non-positive-float|null
     */
    public function getNonPositiveFloat(string $field): ?float
    {
        return $this->getMaxFloat($field, 0.0);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-positive-float>|null
     */
    public function getNonPositiveFloatNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveNonPositiveFloat(...));
    }

    /**
     * @param non-empty-string $field
     * @return non-positive-int|null
     */
    public function getNonPositiveInt(string $field): ?int
    {
        return $this->getMaxInt($field, 0);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-positive-int>|null
     */
    public function getNonPositiveIntNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrieveNonPositiveInt(...));
    }

    /**
     * @param non-empty-string $field
     * @return string<6, 256>|null
     */
    public function getPassword(string $field): ?string
    {
        $value = $this->getString($field);

        try {
            ValidateOpt::password($value);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, 'a string of 6 to 256 characters');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<string<6, 256>>|null
     */
    public function getPasswordNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrievePassword(...));
    }

    /**
     * @param non-empty-string $field
     * @return float<0, 1>|null
     */
    public function getPercentile(string $field): ?float
    {
        return $this->getRangeFloat($field, 0.0, 1.0);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float<0, 1>>|null
     */
    public function getPercentileNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrievePercentile(...));
    }

    /**
     * @param non-empty-string $field
     * @return positive-float|null
     */
    public function getPositiveFloat(string $field): ?float
    {
        $value = $this->getFloat($field);

        try {
            ValidateOpt::positiveFloat($value);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, 'a positive float');
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<positive-float>|null
     */
    public function getPositiveFloatNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrievePositiveFloat(...));
    }

    /**
     * @param non-empty-string $field
     * @return positive-int|null
     */
    public function getPositiveInt(string $field): ?int
    {
        return $this->getMinInt($field, 1);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<positive-int>|null
     */
    public function getPositiveIntNList(string $field): ?array
    {
        return $this->readNList($field, $this->retrievePositiveInt(...));
    }

    /** @param non-empty-string $field */
    public function getRangeFloat(string $field, float $min, float $max): ?float
    {
        Bounds::numeric($min, $max);
        $value = $this->getFloat($field);

        try {
            ValidateOpt::rangeFloat($value, $min, $max);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "a float between {$min} and {$max}");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float>|null
     */
    public function getRangeFloatNList(string $field, float $min, float $max): ?array
    {
        Bounds::numeric($min, $max);

        return $this->readNList($field, fn (string $key) => $this->retrieveRangeFloat($key, $min, $max));
    }

    /** @param non-empty-string $field */
    public function getRangeInt(string $field, int $min, int $max): ?int
    {
        Bounds::numeric($min, $max);
        $value = $this->getInt($field);

        try {
            ValidateOpt::rangeInt($value, $min, $max);
        } catch (InvalidArgumentException) {
            throw new InvalidRequestParamException($field, "an integer between {$min} and {$max}");
        }

        return $value;
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>|null
     */
    public function getRangeIntNList(string $field, int $min, int $max): ?array
    {
        Bounds::numeric($min, $max);

        return $this->readNList($field, fn (string $key) => $this->retrieveRangeInt($key, $min, $max));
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
        $value = $this->getRawValue($field);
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
        return $this->readNList($field, $this->retrieveString(...));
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

    /**
     * @param non-empty-string $field
     * @return email
     */
    public function retrieveEmail(string $field): string
    {
        return $this->getEmail($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<email>
     */
    public function retrieveEmailNList(string $field): array
    {
        return $this->getEmailNList($field) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveFloat(string $field): float
    {
        return $this->getFloat($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float>
     */
    public function retrieveFloatNList(string $field): array
    {
        return $this->getFloatNList($field) ?? throw new MissingRequestParamException($field);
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
        return $this->getInt($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>
     */
    public function retrieveIntNList(string $field): array
    {
        return $this->getIntNList($field) ?? throw new MissingRequestParamException($field);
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
     * @return nlist<LocalClock>
     */
    public function retrieveLocalDateNList(string $field): array
    {
        return $this->getLocalDateNList($field) ?? throw new MissingRequestParamException($field);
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
    public function retrieveMaxFloat(string $field, float $max): float
    {
        return $this->getMaxFloat($field, $max) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float>
     */
    public function retrieveMaxFloatNList(string $field, float $max): array
    {
        return $this->getMaxFloatNList($field, $max) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveMaxInt(string $field, int $max): int
    {
        return $this->getMaxInt($field, $max) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>
     */
    public function retrieveMaxIntNList(string $field, int $max): array
    {
        return $this->getMaxIntNList($field, $max) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $maxLength
     */
    public function retrieveMaxString(string $field, int $maxLength): string
    {
        return $this->getMaxString($field, $maxLength) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $maxLength
     * @return nlist<string>
     */
    public function retrieveMaxStringNList(string $field, int $maxLength): array
    {
        return $this->getMaxStringNList($field, $maxLength) ?? throw new MissingRequestParamException($field);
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

    /** @param non-empty-string $field */
    public function retrieveMinFloat(string $field, float $min): float
    {
        return $this->getMinFloat($field, $min) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float>
     */
    public function retrieveMinFloatNList(string $field, float $min): array
    {
        return $this->getMinFloatNList($field, $min) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveMinInt(string $field, int $min): int
    {
        return $this->getMinInt($field, $min) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>
     */
    public function retrieveMinIntNList(string $field, int $min): array
    {
        return $this->getMinIntNList($field, $min) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     */
    public function retrieveMinMaxString(string $field, int $minLength, int $maxLength): string
    {
        return $this->getMinMaxString($field, $minLength, $maxLength) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     * @param non-negative-int $maxLength
     * @return nlist<string>
     */
    public function retrieveMinMaxStringNList(string $field, int $minLength, int $maxLength): array
    {
        return $this->getMinMaxStringNList($field, $minLength, $maxLength) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     */
    public function retrieveMinString(string $field, int $minLength): string
    {
        return $this->getMinString($field, $minLength) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @param non-negative-int $minLength
     * @return nlist<string>
     */
    public function retrieveMinStringNList(string $field, int $minLength): array
    {
        return $this->getMinStringNList($field, $minLength) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return negative-float
     */
    public function retrieveNegativeFloat(string $field): float
    {
        return $this->getNegativeFloat($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<negative-float>
     */
    public function retrieveNegativeFloatNList(string $field): array
    {
        return $this->getNegativeFloatNList($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return negative-int
     */
    public function retrieveNegativeInt(string $field): int
    {
        return $this->getNegativeInt($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<negative-int>
     */
    public function retrieveNegativeIntNList(string $field): array
    {
        return $this->getNegativeIntNList($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nmap<mixed>
     */
    public function retrieveNMap(string $field): array
    {
        return $this->getNMap($field) ?? throw new MissingRequestParamException($field);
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

    /**
     * @param non-empty-string $field
     * @return non-negative-float
     */
    public function retrieveNonNegativeFloat(string $field): float
    {
        return $this->getNonNegativeFloat($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-negative-float>
     */
    public function retrieveNonNegativeFloatNList(string $field): array
    {
        return $this->getNonNegativeFloatNList($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return non-negative-int
     */
    public function retrieveNonNegativeInt(string $field): int
    {
        return $this->getNonNegativeInt($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-negative-int>
     */
    public function retrieveNonNegativeIntNList(string $field): array
    {
        return $this->getNonNegativeIntNList($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return non-positive-float
     */
    public function retrieveNonPositiveFloat(string $field): float
    {
        return $this->getNonPositiveFloat($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-positive-float>
     */
    public function retrieveNonPositiveFloatNList(string $field): array
    {
        return $this->getNonPositiveFloatNList($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return non-positive-int
     */
    public function retrieveNonPositiveInt(string $field): int
    {
        return $this->getNonPositiveInt($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<non-positive-int>
     */
    public function retrieveNonPositiveIntNList(string $field): array
    {
        return $this->getNonPositiveIntNList($field) ?? throw new MissingRequestParamException($field);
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
     * @return string<6, 256>
     */
    public function retrievePassword(string $field): string
    {
        return $this->getPassword($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<string<6, 256>>
     */
    public function retrievePasswordNList(string $field): array
    {
        return $this->getPasswordNList($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return float<0, 1>
     */
    public function retrievePercentile(string $field): float
    {
        return $this->getPercentile($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float<0, 1>>
     */
    public function retrievePercentileNList(string $field): array
    {
        return $this->getPercentileNList($field) ?? throw new MissingRequestParamException($field);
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
     * @return nlist<positive-float>
     */
    public function retrievePositiveFloatNList(string $field): array
    {
        return $this->getPositiveFloatNList($field) ?? throw new MissingRequestParamException($field);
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
     * @return nlist<positive-int>
     */
    public function retrievePositiveIntNList(string $field): array
    {
        return $this->getPositiveIntNList($field) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveRangeFloat(string $field, float $min, float $max): float
    {
        return $this->getRangeFloat($field, $min, $max) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<float>
     */
    public function retrieveRangeFloatNList(string $field, float $min, float $max): array
    {
        return $this->getRangeFloatNList($field, $min, $max) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    public function retrieveRangeInt(string $field, int $min, int $max): int
    {
        return $this->getRangeInt($field, $min, $max) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<int>
     */
    public function retrieveRangeIntNList(string $field, int $min, int $max): array
    {
        return $this->getRangeIntNList($field, $min, $max) ?? throw new MissingRequestParamException($field);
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
        return $this->getString($field) ?? throw new MissingRequestParamException($field);
    }

    /**
     * @param non-empty-string $field
     * @return nlist<string>
     */
    public function retrieveStringNList(string $field): array
    {
        return $this->getStringNList($field) ?? throw new MissingRequestParamException($field);
    }

    /** @param non-empty-string $field */
    protected function getValue(string $field): mixed
    {
        $value = $this->getRawValue($field);
        if (!is_string($value)) {
            return $value;
        }

        $value = StringUtil::trim($value);

        return match ($value) {
            'null' => null,
            'true' => true,
            'false' => false,
            default => $value,
        };
    }

    /** @param non-empty-string $field */
    private function getRawValue(string $field): mixed
    {
        if (!str_contains($field, '.')) {
            return $this->data[$field] ?? null;
        }

        $value = $this->data;
        foreach (explode('.', $field) as $part) {
            if (!is_array($value)) {
                return null;
            }

            $value = $value[$part] ?? null;
        }

        return $value;
    }

    /**
     * @template T
     * @param non-empty-string $field
     * @param callable(non-empty-string): T $retrieve
     * @return nlist<T>|null
     */
    private function readNList(string $field, callable $retrieve): ?array
    {
        $items = $this->getArray($field);
        if ($items === null) {
            return null;
        }

        $values = [];
        foreach ($items as $index => $_) {
            if (!is_int($index)) {
                throw new InvalidRequestParamException($field, 'an array with integer keys');
            }

            $values[$index] = $retrieve("{$field}.{$index}");
        }

        return $values;
    }
}
