<?php

declare(strict_types=1);

namespace Nektria\Util\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\JsonType as DoctrineJsonType;

/**
 * @template T
 */
abstract class JsonType extends DoctrineJsonType
{
    /**
     * @param T|null $value
     * @return ($value is null ? null : string)
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if ($value === null) {
            return null;
        }

        return $this->convertToDatabase($value);
    }

    /**
     * @param T|null $value
     * @return T|null
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): mixed
    {
        if ($value === null) {
            return null;
        }

        return $this->convertToPhp($value);
    }

    /**
     * @param nmap<mixed> $column
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'JSONB';
    }

    public function getName(): string
    {
        return $this->getTypeName();
    }

    /**
     * @param T $phpValue
     */
    abstract protected function convertToDatabase($phpValue): string;

    /**
     * @return T
     */
    abstract protected function convertToPhp(string $databaseValue);

    abstract protected function getTypeName(): string;
}
