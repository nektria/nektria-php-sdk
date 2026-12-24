<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use PHPStan\Analyser\NameScope;
use PHPStan\PhpDoc\TypeNodeResolverExtension;
use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprIntegerNode;
use PHPStan\PhpDocParser\Ast\ConstExpr\ConstExprStringNode;
use PHPStan\PhpDocParser\Ast\Type\ConstTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Type\ErrorType;
use PHPStan\Type\Type;

use function count;

use const FILTER_VALIDATE_INT;
use const PHP_INT_MAX;

final class StringConstraintResolver implements TypeNodeResolverExtension
{
    public function resolve(TypeNode $typeNode, NameScope $nameScope): ?Type
    {
        if ($typeNode instanceof IdentifierTypeNode && $typeNode->name === 'email') {
            return new EmailType();
        }
        if (!$typeNode instanceof GenericTypeNode) {
            return null;
        }
        $name = (string) $typeNode->type;
        $args = $typeNode->genericTypes;

        if ($name === 'regex-string') {
            if (
                count($args) !== 1
                || !$args[0] instanceof ConstTypeNode
                || !$args[0]->constExpr instanceof ConstExprStringNode
            ) {
                return new ErrorType();
            }

            return ConstrainedStringType::regex($args[0]->constExpr->value) ?? new ErrorType();
        }
        if ($name !== 'string') {
            return null;
        }
        if (count($args) !== 2) {
            return new ErrorType();
        }
        $min = $this->bound($args[0], 'min', 0);
        $max = $this->bound($args[1], 'max', PHP_INT_MAX);

        return $min === null || $max === null || $min > $max
            ? new ErrorType()
            : ConstrainedStringType::length($min, $max);
    }

    private function bound(TypeNode $node, string $keyword, int $default): ?int
    {
        if ($node instanceof IdentifierTypeNode && $node->name === $keyword) {
            return $default;
        }
        if (!$node instanceof ConstTypeNode || !$node->constExpr instanceof ConstExprIntegerNode) {
            return null;
        }
        $value = filter_var($node->constExpr->value, FILTER_VALIDATE_INT);

        return $value === false || $value < 0 ? null : $value;
    }
}
