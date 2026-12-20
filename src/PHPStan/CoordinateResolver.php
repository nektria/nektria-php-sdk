<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use PHPStan\Analyser\NameScope;
use PHPStan\PhpDoc\TypeNodeResolverExtension;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Type\Type;

final class CoordinateResolver implements TypeNodeResolverExtension
{
    public function __construct(private readonly TypeStringResolver $typeStringResolver) {}

    public function resolve(TypeNode $typeNode, NameScope $nameScope): ?Type
    {
        if (!$typeNode instanceof IdentifierTypeNode) {
            return null;
        }

        return match ($typeNode->name) {
            'latitude' => $this->typeStringResolver->resolve('float<-90, 90>'),
            'longitude' => $this->typeStringResolver->resolve('float<-180, 180>'),
            default => null,
        };
    }
}
