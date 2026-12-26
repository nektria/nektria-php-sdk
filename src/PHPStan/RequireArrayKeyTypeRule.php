<?php

declare(strict_types=1);

namespace Nektria\PHPStan;

use Generator;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\PhpDocParser\Ast\Attribute;
use PHPStan\PhpDocParser\Ast\Node as PhpDocNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function count;
use function get_object_vars;
use function in_array;
use function is_array;
use function strtolower;

/**
 * @implements Rule<FileNode>
 */
final class RequireArrayKeyTypeRule implements Rule
{
    private readonly NodeFinder $finder;

    public function __construct(
        private readonly Lexer $lexer,
        private readonly PhpDocParser $parser,
    ) {
        $this->finder = new NodeFinder();
    }

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        foreach ($this->comments($node) as $comment) {
            $doc = $this->parser->parse(new TokenIterator($this->lexer->tokenize($comment->getText())));
            foreach ($this->arrayErrors($doc) as $relativeLine => $message) {
                $line = $comment->getStartLine() + $relativeLine - 1;
                $errors[$line] ??= RuleErrorBuilder::message($message)
                    ->identifier('nektria.arrayKey')
                    ->line($line)
                    ->build();
            }
        }

        return array_values($errors);
    }

    /**
     * Read each file once, including unused traits and consecutive @var annotations.
     *
     * @return Generator<int, Doc>
     */
    private function comments(FileNode $file): Generator
    {
        $nodes = $this->finder->find($file->getNodes(), static fn (Node $node) => $node->getDocComment() !== null);
        foreach ($nodes as $node) {
            foreach ($node->getComments() as $comment) {
                if ($comment instanceof Doc) {
                    yield $comment;
                }
            }
        }
    }

    /**
     * @return Generator<int, string>
     */
    private function arrayErrors(PhpDocNode $node, int $line = 1): Generator
    {
        $line = $node->getAttribute(Attribute::START_LINE) ?? $line;
        if ($node instanceof ArrayTypeNode || $node instanceof GenericTypeNode) {
            $message = $this->arrayError($node);
            if ($message !== null) {
                yield $line => $message;
            }
        }

        foreach (get_object_vars($node) as $value) {
            foreach (is_array($value) ? $value : [$value] as $child) {
                if ($child instanceof PhpDocNode) {
                    yield from $this->arrayErrors($child, $line);
                }
            }
        }
    }

    private function arrayError(ArrayTypeNode | GenericTypeNode $node): ?string
    {
        if ($node instanceof ArrayTypeNode) {
            return 'Use nlist<T> for integer keys, nmap<T> for non-empty string keys or array<T> for either.';
        }

        $name = strtolower((string) $node->type);
        $args = $node->genericTypes;
        if ($name === 'non-empty-array') {
            return count($args) === 2 && in_array((string) $args[0], ['int', 'string'], true)
                ? null
                : 'Specify int or string as the key type of non-empty-array.';
        }
        if ($name !== 'array' && $name !== 'list') {
            return null;
        }
        if ($name === 'array' && count($args) === 1) {
            return null;
        }

        $key = $name === 'list' ? 'int' : (count($args) === 2 ? (string) $args[0] : null);
        $value = $args[count($args) - 1] ?? null;
        $type = $value instanceof IdentifierTypeNode ? (string) $value : 'T';

        return match ($key) {
            'int' => "Use nlist<{$type}> for integer keys.",
            'string', 'non-empty-string' => "Use nmap<{$type}> for non-empty string keys.",
            default => "Use array<{$type}> when keys can be integers or strings.",
        };
    }
}
