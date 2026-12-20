<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use InvalidArgumentException;
use Nektria\Util\Validate;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\TrinaryLogic;
use PHPStan\Type\AcceptsResult;
use PHPStan\Type\CompoundType;
use PHPStan\Type\IsSuperTypeOfResult;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\VerbosityLevel;

use function count;

final class UuidType extends StringType
{
    public function describe(VerbosityLevel $level): string
    {
        return 'uuid';
    }

    public function toPhpDocNode(): TypeNode
    {
        return new IdentifierTypeNode('uuid');
    }

    public function accepts(Type $type, bool $strictTypes): AcceptsResult
    {
        if ($type instanceof CompoundType) {
            return $type->isAcceptedBy($this, $strictTypes);
        }

        return AcceptsResult::createFromBoolean($this->isSuperTypeOf($type)->yes());
    }

    public function isSuperTypeOf(Type $type): IsSuperTypeOfResult
    {
        if ($type instanceof self) {
            return IsSuperTypeOfResult::createYes();
        }

        if ($type instanceof CompoundType) {
            return $type->isSubTypeOf($this);
        }

        if ($type->isString()->no() || $type->isNumericString()->yes()) {
            return IsSuperTypeOfResult::createNo();
        }

        if (!$type->isConstantValue()->yes() || count($type->getConstantStrings()) !== 1) {
            return IsSuperTypeOfResult::createMaybe();
        }

        try {
            Validate::uuid4($type->getConstantStrings()[0]->getValue());
        } catch (InvalidArgumentException) {
            return IsSuperTypeOfResult::createNo();
        }

        return IsSuperTypeOfResult::createYes();
    }

    public function isNonEmptyString(): TrinaryLogic
    {
        return TrinaryLogic::createYes();
    }

    public function isNonFalsyString(): TrinaryLogic
    {
        return TrinaryLogic::createYes();
    }

    public function isNumericString(): TrinaryLogic
    {
        return TrinaryLogic::createNo();
    }

    public function isLowercaseString(): TrinaryLogic
    {
        return TrinaryLogic::createYes();
    }
}
