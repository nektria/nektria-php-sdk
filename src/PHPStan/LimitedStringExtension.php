<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use Nektria\Util\ArrayDataFetcher;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function in_array;

use const PHP_INT_MAX;

/** @implements Rule<MethodCall> */
final class LimitedStringExtension implements DynamicMethodReturnTypeExtension, Rule
{
    private const array METHODS = ['getLimitedString', 'retrieveLimitedString'];

    public function getClass(): string
    {
        return ArrayDataFetcher::class;
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        Scope $scope,
    ): ?Type {
        [$min, $max] = $this->limits($methodCall, $scope);
        if ($min < 0 || $max < $min || ($min === 0 && $max === PHP_INT_MAX)) {
            return null;
        }

        $type = ConstrainedStringType::length($min, $max);

        return $methodReflection->getName() === 'getLimitedString' ? TypeCombinator::addNull($type) : $type;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), self::METHODS, true);
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (
            !$node->name instanceof Identifier
            || !in_array($node->name->toString(), self::METHODS, true)
            || $node->isFirstClassCallable()
            || !(new ObjectType(ArrayDataFetcher::class))->isSuperTypeOf($scope->getType($node->var))->yes()
        ) {
            return [];
        }

        [$min, $max] = $this->limits($node, $scope);
        if ($max < 0 || $min <= $max) {
            return [];
        }

        return [
            RuleErrorBuilder::message("Minimum length {$min} exceeds maximum length {$max}.")
                ->identifier('nektria.invalidLengthRange')
                ->build(),
        ];
    }

    /** @return array{int, int} */
    private function limits(MethodCall $call, Scope $scope): array
    {
        $min = 0;
        $max = ArrayDataFetcher::DEFAULT_MAX_STRING_LENGTH;
        foreach ($call->getArgs() as $index => $arg) {
            if ($arg->unpack) {
                return [0, PHP_INT_MAX];
            }
            $key = $arg->name->name ?? $index;
            if ($key === 'field' || $key === 0) {
                continue;
            }
            $type = $scope->getType($arg->value);
            if ($key === 'maxLength' || $key === 2) {
                $max = $type instanceof ConstantIntegerType ? $type->getValue() : PHP_INT_MAX;
            } elseif (($key === 'minLength' || $key === 1) && $type instanceof ConstantIntegerType) {
                $min = $type->getValue();
            }
        }

        return [$min, $max];
    }
}
