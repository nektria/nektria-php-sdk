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
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ArrayType;
use PHPStan\Type\Constant\ConstantFloatType;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerRangeType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function count;
use function in_array;
use function is_int;

use const PHP_INT_MAX;

/** @implements Rule<CallLike> */
final class RangeExtension implements DynamicMethodReturnTypeExtension, Rule
{
    // The value, list or field name is always the first parameter.
    private const array PARAMETERS = [
        'minInt' => [1 => 'min'],
        'maxInt' => [1 => 'max'],
        'rangeInt' => [1 => 'min', 2 => 'max'],
        'minFloat' => [1 => 'min'],
        'maxFloat' => [1 => 'max'],
        'rangeFloat' => [1 => 'min', 2 => 'max'],
        'minString' => [1 => 'minLength'],
        'maxString' => [1 => 'maxLength'],
        'minMaxString' => [1 => 'minLength', 2 => 'maxLength'],
    ];

    private const array VALIDATORS = [Validate::class, ValidateOpt::class, ValidateEach::class];

    public function __construct(private readonly TypeStringResolver $typeStringResolver) {}

    public function getClass(): string
    {
        return ArrayDataFetcher::class;
    }

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    public static function hasDynamicBound(string $method, StaticCall $call, Scope $scope): bool
    {
        [$min, $max] = self::bounds($method, $call, $scope);

        return (int) ($min !== null) + (int) ($max !== null) < count(self::PARAMETERS[$method]);
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        Scope $scope,
    ): ?Type {
        $name = $methodReflection->getName();
        $method = self::readerValidator($name);
        if ($method === null) {
            return null;
        }

        $type = $this->valueType($method, $methodCall, $scope);
        if ($type === null) {
            return null;
        }
        if (str_ends_with($name, 'NList')) {
            $type = new ArrayType(new IntegerType(), $type);
        }

        return str_starts_with($name, 'get') ? TypeCombinator::addNull($type) : $type;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return self::readerValidator($methodReflection->getName()) !== null;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node instanceof MethodCall && !$node instanceof StaticCall) {
            return [];
        }
        if (!$node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return [];
        }

        $name = $node->name->toString();
        if ($node instanceof StaticCall) {
            if (
                !self::supportsValidator($name)
                || !$node->class instanceof Name
                || !in_array($scope->resolveName($node->class), self::VALIDATORS, true)
            ) {
                return [];
            }
            $method = $name;
        } else {
            $method = self::readerValidator($name);
            if (
                $method === null
                || !(new ObjectType(ArrayDataFetcher::class))->isSuperTypeOf($scope->getType($node->var))->yes()
            ) {
                return [];
            }
        }

        [$min, $max] = self::bounds($method, $node, $scope);
        if (($min !== null && !is_finite($min)) || ($max !== null && !is_finite($max))) {
            return [
                RuleErrorBuilder::message('Range bounds must be finite.')
                    ->identifier('nektria.invalidRange')
                    ->build(),
            ];
        }
        if ($min === null || $max === null || $min <= $max) {
            return [];
        }

        $length = str_ends_with($method, 'String');

        return [
            RuleErrorBuilder::message($length
                ? "Minimum length {$min} exceeds maximum length {$max}."
                : "Minimum {$min} exceeds maximum {$max}.")
                ->identifier($length ? 'nektria.invalidLengthRange' : 'nektria.invalidRange')
                ->build(),
        ];
    }

    public static function supportsValidator(string $method): bool
    {
        return isset(self::PARAMETERS[$method]);
    }

    public function valueType(string $method, CallLike $call, Scope $scope): ?Type
    {
        [$min, $max] = self::bounds($method, $call, $scope);
        if ($min !== null && $max !== null && $min > $max) {
            return null;
        }

        if (str_ends_with($method, 'Float')) {
            if ($min === null && $max === null) {
                return new FloatType();
            }
            if (($min !== null && !is_finite($min)) || ($max !== null && !is_finite($max))) {
                return null;
            }

            $lower = $min === null ? 'min' : var_export((float) $min, true);
            $upper = $max === null ? 'max' : var_export((float) $max, true);

            return $this->typeStringResolver->resolve("float<{$lower}, {$upper}>");
        }

        if (($min !== null && !is_int($min)) || ($max !== null && !is_int($max))) {
            return null;
        }
        if (str_ends_with($method, 'Int')) {
            return IntegerRangeType::fromInterval($min, $max);
        }

        $min ??= 0;
        $max ??= PHP_INT_MAX;
        if ($min < 0 || $max < $min) {
            return null;
        }

        return $min === 0 && $max === PHP_INT_MAX
            ? new StringType()
            : ConstrainedStringType::length($min, $max);
    }

    /** @return array{int|float|null, int|float|null} */
    private static function bounds(string $method, CallLike $call, Scope $scope): array
    {
        $min = null;
        $max = null;
        foreach ($call->getArgs() as $index => $arg) {
            if ($arg->unpack) {
                return [null, null];
            }
            $key = $arg->name->name ?? self::PARAMETERS[$method][$index] ?? null;
            if ($key === null || !in_array($key, self::PARAMETERS[$method], true)) {
                continue;
            }

            $type = $scope->getType($arg->value);
            if (!$type instanceof ConstantIntegerType && !$type instanceof ConstantFloatType) {
                continue;
            }

            if ($key === 'min' || $key === 'minLength') {
                $min = $type->getValue();
            } else {
                $max = $type->getValue();
            }
        }

        return [$min, $max];
    }

    private static function readerValidator(string $name): ?string
    {
        if (str_starts_with($name, 'get')) {
            $name = substr($name, 3);
        } elseif (str_starts_with($name, 'retrieve')) {
            $name = substr($name, 8);
        } else {
            return null;
        }

        $method = lcfirst(str_ends_with($name, 'NList') ? substr($name, 0, -5) : $name);

        return self::supportsValidator($method) ? $method : null;
    }
}
