<?php

declare(strict_types=1);

namespace Hofff\Contao\LanguageRelations\Test\Util;

use Hofff\Contao\LanguageRelations\Util\StringUtil;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(StringUtil::class)]
final class StringUtilTest extends TestCase
{
    /** @return iterable<string, array{string, string, int}> */
    public static function tabProvider(): iterable
    {
        yield 'no tabs' => ['foo bar', 'foo bar', 4];
        yield 'leading tab' => ["\tfoo", '    foo', 4];
        yield 'tab aligns to next column' => ["ab\tc", 'ab  c', 4];
        yield 'multiple tabs' => ["a\t\tb", 'a       b', 4];
        yield 'custom width' => ["a\tb", 'a b', 2];
        yield 'every line is handled' => ["a\tb\nab\tc", "a   b\nab  c", 4];
    }

    #[DataProvider('tabProvider')]
    public function testTabsToSpaces(string $input, string $expected, int $width): void
    {
        self::assertSame($expected, StringUtil::tabsToSpaces($input, $width));
    }
}
