<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprIntegerNode;
use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprStringNode;
use PHPStan\PhpDocParser\Ast\Type\ConstTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\TrinaryLogic;
use PHPStan\Type\AcceptsResult;
use PHPStan\Type\CompoundType;
use PHPStan\Type\IsSuperTypeOfResult;
use PHPStan\Type\NeverType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\VerbosityLevel;

use function count;

use const PHP_INT_MAX;

final class ConstrainedStringType extends StringType
{
    private function __construct(
        private readonly int $min,
        private readonly int $max,
        private readonly ?string $pattern,
    ) {
        parent::__construct();
    }

    public static function length(int $min, int $max): self
    {
        return new self($min, $max, null);
    }

    public static function regex(string $pattern): ?self
    {
        // A malformed pattern in PHPDoc must not emit a PHP warning during analysis.
        return @preg_match($pattern, '') === false ? null : new self(0, PHP_INT_MAX, $pattern);
    }

    public function describe(VerbosityLevel $level): string
    {
        return (string) $this->toPhpDocNode();
    }

    public function toPhpDocNode(): TypeNode
    {
        if ($this->pattern !== null) {
            return new GenericTypeNode(new IdentifierTypeNode('regex-string'), [
                new ConstTypeNode(new ConstExprStringNode($this->pattern, ConstExprStringNode::SINGLE_QUOTED)),
            ]);
        }

        return new GenericTypeNode(new IdentifierTypeNode('string'), [
            new ConstTypeNode(new ConstExprIntegerNode((string) $this->min)),
            $this->max === PHP_INT_MAX
                ? new IdentifierTypeNode('max')
                : new ConstTypeNode(new ConstExprIntegerNode((string) $this->max)),
        ]);
    }

    public function equals(Type $type): bool
    {
        return $type instanceof self && $this->pattern === $type->pattern
            && $this->min === $type->min && $this->max === $type->max;
    }

    public function accepts(Type $type, bool $strictTypes): AcceptsResult
    {
        if ($this->isSuperTypeOf($type)->yes()) {
            return AcceptsResult::createYes();
        }
        if ($type instanceof CompoundType) {
            return $type->isAcceptedBy($this, $strictTypes);
        }

        return AcceptsResult::createNo();
    }

    public function isSuperTypeOf(Type $type): IsSuperTypeOfResult
    {
        if ($this->pattern === null && $this->max === PHP_INT_MAX && $type->isString()->yes()) {
            if ($this->min === 0 || ($this->min === 1 && $type->isNonEmptyString()->yes())) {
                return IsSuperTypeOfResult::createYes();
            }
        }

        if ($type instanceof CompoundType) {
            return $type->isSubTypeOf($this);
        }
        if ($type->isString()->no()) {
            return IsSuperTypeOfResult::createNo();
        }
        if ($this->equals($type)) {
            return IsSuperTypeOfResult::createYes();
        }

        $strings = $type->getConstantStrings();
        if (count($strings) === 1 && $type->isConstantValue()->yes()) {
            return $this->matches($strings[0]->getValue())
                ? IsSuperTypeOfResult::createYes()
                : IsSuperTypeOfResult::createNo();
        }

        if ($this->pattern === null && $type instanceof self && $type->pattern === null) {
            if ($type->min >= $this->min && $type->max <= $this->max) {
                return IsSuperTypeOfResult::createYes();
            }
            if ($type->min > $this->max || $type->max < $this->min) {
                return IsSuperTypeOfResult::createNo();
            }
        }

        return IsSuperTypeOfResult::createMaybe();
    }

    public function tryIntersect(Type $otherType): ?Type
    {
        // Combine minLength() and maxLength() regardless of the order of the calls.
        if ($this->pattern !== null || !$otherType instanceof self || $otherType->pattern !== null) {
            return null;
        }
        $min = max($this->min, $otherType->min);
        $max = min($this->max, $otherType->max);

        return $min > $max ? new NeverType() : self::length($min, $max);
    }

    public function isNonEmptyString(): TrinaryLogic
    {
        return $this->min > 0 ? TrinaryLogic::createYes() : TrinaryLogic::createMaybe();
    }

    public function isNonFalsyString(): TrinaryLogic
    {
        return $this->min > 1 ? TrinaryLogic::createYes() : TrinaryLogic::createMaybe();
    }

    private function matches(string $value): bool
    {
        if ($this->pattern !== null) {
            return preg_match($this->pattern, $value) === 1;
        }

        $length = mb_strlen($value, 'UTF-8');

        return $length >= $this->min && $length <= $this->max;
    }
}
