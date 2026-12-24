<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use Nektria\Util\ArrayDataFetcher;
use Nektria\Util\Validate;
use Nektria\Util\ValidateEach;
use Nektria\Util\ValidateOpt;
use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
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

/** @implements Rule<CallLike> */
final class LimitedStringExtension implements DynamicMethodReturnTypeExtension, Rule
{
    private const array METHODS = ['getLimitedString', 'retrieveLimitedString'];

    private const array VALIDATORS = [Validate::class, ValidateOpt::class, ValidateEach::class];

    public function getClass(): string
    {
        return ArrayDataFetcher::class;
    }

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        Scope $scope,
    ): ?Type {
        $type = self::lengthType($methodCall, $scope);
        if ($type === null) {
            return null;
        }

        return $methodReflection->getName() === 'getLimitedString' ? TypeCombinator::addNull($type) : $type;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), self::METHODS, true);
    }

    public static function lengthType(MethodCall | StaticCall $call, Scope $scope): ?ConstrainedStringType
    {
        [$min, $max] = self::limits($call, $scope);
        if ($min < 0 || $max < $min || ($min === 0 && $max === PHP_INT_MAX)) {
            return null;
        }

        return ConstrainedStringType::length($min, $max);
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->isLengthCall($node, $scope) || $node->isFirstClassCallable()) {
            return [];
        }

        [$min, $max] = self::limits($node, $scope);
        if ($max < 0 || $min <= $max) {
            return [];
        }

        return [
            RuleErrorBuilder::message("Minimum length {$min} exceeds maximum length {$max}.")
                ->identifier('nektria.invalidLengthRange')
                ->build(),
        ];
    }

    private function isLengthCall(CallLike $call, Scope $scope): bool
    {
        if ($call instanceof StaticCall) {
            return $call->name instanceof Identifier
                && $call->name->toString() === 'minLength'
                && $call->class instanceof Name
                && in_array($scope->resolveName($call->class), self::VALIDATORS, true);
        }

        return $call instanceof MethodCall
            && $call->name instanceof Identifier
            && in_array($call->name->toString(), self::METHODS, true)
            && (new ObjectType(ArrayDataFetcher::class))->isSuperTypeOf($scope->getType($call->var))->yes();
    }

    /** @return array{int, int} */
    private static function limits(CallLike $call, Scope $scope): array
    {
        $min = 0;
        $max = Validate::DEFAULT_MAX_STRING_LENGTH;
        foreach ($call->getArgs() as $index => $arg) {
            if ($arg->unpack) {
                return [0, PHP_INT_MAX];
            }
            $key = $arg->name->name ?? $index;
            if (!in_array($key, [1, 2, 'length', 'minLength', 'maxLength'], true)) {
                continue;
            }
            $type = $scope->getType($arg->value);
            if ($key === 'maxLength' || $key === 2) {
                $max = $type instanceof ConstantIntegerType ? $type->getValue() : PHP_INT_MAX;
            } elseif ($type instanceof ConstantIntegerType) {
                $min = $type->getValue();
            }
        }

        return [$min, $max];
    }
}
