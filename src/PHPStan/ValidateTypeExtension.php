<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use Nektria\Util\Validate;
use Nektria\Util\ValidateEach;
use Nektria\Util\ValidateOpt;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\Analyser\SpecifiedTypes;
use PHPStan\Analyser\TypeSpecifier;
use PHPStan\Analyser\TypeSpecifierAwareExtension;
use PHPStan\Analyser\TypeSpecifierContext;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\StaticMethodTypeSpecifyingExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function count;
use function in_array;
use function is_int;
use function is_string;

use const PHP_INT_MAX;

final class ValidateTypeExtension implements StaticMethodTypeSpecifyingExtension, TypeSpecifierAwareExtension
{
    private TypeSpecifier $typeSpecifier;

    /** @param class-string<Validate|ValidateEach|ValidateOpt> $validator */
    public function __construct(
        private readonly string $validator,
        private readonly TypeStringResolver $typeStringResolver,
    ) {}

    public function getClass(): string
    {
        return $this->validator;
    }

    public function isStaticMethodSupported(
        MethodReflection $staticMethodReflection,
        StaticCall $node,
        TypeSpecifierContext $context,
    ): bool {
        if ($this->validator === ValidateEach::class) {
            return $context->null() && $staticMethodReflection->getName() === 'uuid4';
        }

        return $context->null() && in_array(
            $staticMethodReflection->getName(),
            ['uuid4', 'minLength', 'maxLength', 'regexp', 'greaterThan', 'greaterOrEqualThan'],
            true,
        );
    }

    public function specifyTypes(
        MethodReflection $staticMethodReflection,
        StaticCall $node,
        Scope $scope,
        TypeSpecifierContext $context,
    ): SpecifiedTypes {
        $argument = null;
        $constraint = null;
        foreach ($node->getArgs() as $index => $arg) {
            if ($arg->unpack) {
                return new SpecifiedTypes();
            }
            $key = $arg->name->name ?? $index;
            if (in_array($key, [0, 'value', 'values', 'id', 'number'], true)) {
                $argument = $arg->value;
            } elseif (in_array($key, [1, 'length', 'regexp', 'limit'], true)) {
                $constraint = $arg->value;
            }
        }
        if ($argument === null) {
            return new SpecifiedTypes();
        }

        $method = $staticMethodReflection->getName();
        if ($this->validator === ValidateEach::class) {
            $type = $this->typeStringResolver->resolve('nlist<uuid>');
            if ($type->isSuperTypeOf($scope->getType($argument))->yes()) {
                return new SpecifiedTypes();
            }
        } elseif ($method === 'uuid4') {
            $type = new UuidType();
        } else {
            if ($constraint === null) {
                return new SpecifiedTypes();
            }
            $type = $this->constraintType($method, $scope->getType($argument), $scope->getType($constraint));
            if ($type === null) {
                return new SpecifiedTypes();
            }
        }
        if ($this->validator === ValidateOpt::class) {
            $type = TypeCombinator::addNull($type);
        }

        return $this->typeSpecifier->create(
            $argument,
            $type,
            TypeSpecifierContext::createTruthy(),
            scope: $scope,
        );
    }

    public function setTypeSpecifier(TypeSpecifier $typeSpecifier): void
    {
        $this->typeSpecifier = $typeSpecifier;
    }

    private function constraintType(string $method, Type $argument, Type $constraint): ?Type
    {
        $values = $constraint->getConstantScalarValues();
        if (!$constraint->isConstantScalarValue()->yes() || count($values) !== 1) {
            return null;
        }

        $value = $values[0];
        if ($method === 'greaterThan' || $method === 'greaterOrEqualThan') {
            // Validate also accepts strings, where the comparison does not imply a numeric range.
            if (!$argument->isString()->no() || ($value !== 0 && $value !== 0.0)) {
                return null;
            }

            return $this->typeStringResolver->resolve(
                $method === 'greaterThan' ? 'positive-int|positive-float' : 'non-negative-int|non-negative-float',
            );
        }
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
