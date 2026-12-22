<?php

declare(strict_types=1);

namespace Nektria\Tests\PHPStan;

use Nektria\PHPStan\RequireArrayKeyTypeRule;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<RequireArrayKeyTypeRule>
 */
final class RequireArrayKeyTypeRuleTest extends RuleTestCase
{
    public function testArrayAliases(): void
    {
        $this->analyse([__DIR__ . '/arrayTypes.php.fixture'], [
            ['Use nmap<int> for string keys.', 10],
            ['Use nlist<CompassCoordinateWithHash> for integer keys.', 17],
            ['Use nmap<bool> for string keys.', 19],
            ['Use nlist<T> for integer keys, nmap<T> for string keys or array<T> for either.', 23],
            ['Use nlist<string> for integer keys.', 26],
            ['Use array<float> when keys can be integers or strings.', 32],
            ['Use nlist<string> for integer keys.', 45],
            ['Use nmap<bool> for string keys.', 48],
            ['Use array<int> when keys can be integers or strings.', 51],
        ]);
    }

    protected function getRule(): RequireArrayKeyTypeRule
    {
        return new RequireArrayKeyTypeRule(
            self::getContainer()->getByType(Lexer::class),
            self::getContainer()->getByType(PhpDocParser::class),
        );
    }
}
