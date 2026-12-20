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
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function count;
use function in_array;
use function is_int;
use function is_string;

use const PHP_INT_MAX;

final class ValidateStringExtension implements StaticMethodTypeSpecifyingExtension, TypeSpecifierAwareExtension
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
        return $context->null() && in_array(
            $staticMethodReflection->getName(),
            ['uuid4', 'minLength', 'maxLength', 'regexp'],
            true,
        );
    }

    public function specifyTypes(
        MethodReflection $staticMethodReflection,
        StaticCall $node,
        Scope $scope,
        TypeSpecifierContext $context,
    ): SpecifiedTypes {
        $args = $node->getArgs();
        if (!isset($args[0]) || $args[0]->unpack) {
            return new SpecifiedTypes();
        }

        $method = $staticMethodReflection->getName();
        $argument = $args[0];
        if ($method === 'uuid4') {
            $type = new UuidType();
        } else {
            if (!isset($args[1]) || $args[1]->unpack) {
                return new SpecifiedTypes();
            }
            // Named arguments may put the pattern or length before the value.
            if ($args[1]->name?->name === 'value') {
                $argument = $args[1];
                $constraint = $args[0];
            } else {
                $constraint = $args[1];
            }

            $type = $this->constraintType($method, $scope->getType($constraint->value));
            if ($type === null) {
                return new SpecifiedTypes();
            }
        }
        if ($this->validator === ValidateOpt::class) {
            $type = TypeCombinator::addNull($type);
        }

        // Keep runtime checks in messages whose PHPDoc already guarantees the type.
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

    private function constraintType(string $method, Type $constraint): ?ConstrainedStringType
    {
        $values = $constraint->getConstantScalarValues();
        if (!$constraint->isConstantScalarValue()->yes() || count($values) !== 1) {
            return null;
        }

        $value = $values[0];
        if ($method === 'regexp' && is_string($value)) {
            return ConstrainedStringType::regex($value);
        }
        if (!is_int($value) || $value < 0) {
            return null;
        }

        return match ($method) {
            'minLength' => ConstrainedStringType::length($value, PHP_INT_MAX),
            'maxLength' => ConstrainedStringType::length(0, $value),
            default => null,
        };
    }
}
