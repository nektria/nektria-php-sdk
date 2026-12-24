<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use Nektria\Util\Validate;

final class EmailType extends ValidatedStringType
{
    protected function name(): string
    {
        return 'email';
    }

    protected function validate(string $value): void
    {
        Validate::email($value);
    }
}
