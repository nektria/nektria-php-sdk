<?php

declare(strict_types=1);

namespace Nektria\Entity;

interface EntityInterface
{
    /** @return non-empty-string */
    public function id(): string;

    public function refresh(): void;
}
