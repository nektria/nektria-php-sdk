<?php

declare(strict_types=1);

namespace Nektria\Util\Doctrine\Type;

use Nektria\Util\JsonUtil;

/**
 * @extends JsonType<array<mixed>>
 */
class ArrayType extends JsonType
{
    protected function convertToDatabase($phpValue): string
    {
        return JsonUtil::encode($phpValue);
    }

    protected function convertToPhp(string $databaseValue): array
    {
        return JsonUtil::decode($databaseValue);
    }

    protected function getTypeName(): string
    {
        return 'array_item';
    }
}
