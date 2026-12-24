<?php

declare(strict_types=1);

namespace Nektria\Tests\PHPStan;

use Nektria\Util\ValidateEach;

use function PHPStan\Testing\assertType;

function validateShiftIds(?string $rawIds): void
{
    $ids = null;
    if ($rawIds !== null) {
        $ids = explode(',', $rawIds);
        ValidateEach::uuid4($ids);
    }

    assertType('non-empty-list<uuid>|null', $ids);
}

/**
 * @param nlist<string> $ids
 * @param nlist<uuid>|null $validated
 */
function validateUuidList(array $ids, ?array $validated): void
{
    ValidateEach::uuid4(values: $ids);
    assertType('array<int, uuid>', $ids);

    // @phpstan-ignore staticMethod.alreadyNarrowedType (Both the UUID list and the empty fallback are already valid.)
    ValidateEach::uuid4($validated ?? []);
}
