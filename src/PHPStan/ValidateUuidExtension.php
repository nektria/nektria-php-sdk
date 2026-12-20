<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use Nektria\Util\Validate;
use Nektria\Util\ValidateOpt;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Analyser\SpecifiedTypes;
use PHPStan\Analyser\TypeSpecifier;
use PHPStan\Analyser\TypeSpecifierAwareExtension;
use PHPStan\Analyser\TypeSpecifierContext;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\StaticMethodTypeSpecifyingExtension;
use PHPStan\Type\TypeCombinator;

final class ValidateUuidExtension implements StaticMethodTypeSpecifyingExtension, TypeSpecifierAwareExtension
{
    private TypeSpecifier $typeSpecifier;

    /** @param class-string<Validate|ValidateOpt> $validator */
    public function __construct(private readonly string $validator) {}

    public function getClass(): string
    {
        return $this->validator;
    }

    public function isStaticMethodSupported(
        MethodReflection $staticMethodReflection,
        StaticCall $node,
        TypeSpecifierContext $context,
    ): bool {
        return $staticMethodReflection->getName() === 'uuid4' && $context->null();
    }

    public function specifyTypes(
        MethodReflection $staticMethodReflection,
        StaticCall $node,
        Scope $scope,
        TypeSpecifierContext $context,
    ): SpecifiedTypes {
        $argument = $node->getArgs()[0] ?? null;
        if ($argument === null || $argument->unpack) {
            return new SpecifiedTypes();
        }

        $uuid = new UuidType();
        $type = $this->validator === ValidateOpt::class ? TypeCombinator::addNull($uuid) : $uuid;

        // A message may still validate an already typed UUID at runtime.
        if ($type->isSuperTypeOf($scope->getType($argument->value))->yes()) {
            return new SpecifiedTypes();
        }

        return $this->typeSpecifier->create(
            $argument->value,
            $type,
            TypeSpecifierContext::createTruthy(),
            scope: $scope,
        );
    }

    public function setTypeSpecifier(TypeSpecifier $typeSpecifier): void
    {
        $this->typeSpecifier = $typeSpecifier;
    }
}
