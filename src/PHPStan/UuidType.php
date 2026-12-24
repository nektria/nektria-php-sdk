<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use Nektria\Util\Validate;
use PHPStan\TrinaryLogic;

final class UuidType extends ValidatedStringType
{
    protected function name(): string
    {
        return 'uuid';
    }

    protected function validate(string $value): void
    {
        Validate::uuid4($value);
    }

    public function isLowercaseString(): TrinaryLogic
    {
        return TrinaryLogic::createYes();
    }
}
