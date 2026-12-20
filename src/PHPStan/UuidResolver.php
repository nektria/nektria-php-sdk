<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use PHPStan\Analyser\NameScope;
use PHPStan\PhpDoc\TypeNodeResolverExtension;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Type\Type;

final class UuidResolver implements TypeNodeResolverExtension
{
    public function resolve(TypeNode $typeNode, NameScope $nameScope): ?Type
    {
        return $typeNode instanceof IdentifierTypeNode && $typeNode->name === 'uuid'
            ? new UuidType()
            : null;
    }
}
