<?php

declare(strict_types=1);

namespace Hofff\Contao\LanguageRelations\Test\Util;

use Hofff\Contao\LanguageRelations\Util\QueryUtil;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(QueryUtil::class)]
final class QueryUtilTest extends TestCase
{
    public function testWildcardsCreatesOnePlaceholderPerParameter(): void
    {
        self::assertSame('?,?,?', QueryUtil::wildcards([1, 2, 3]));
        self::assertSame('?', QueryUtil::wildcards(5));
        self::assertSame('', QueryUtil::wildcards([]));
    }

    public function testWildcardsAcceptsCustomPlaceholder(): void
    {
        self::assertSame(':a,:a', QueryUtil::wildcards([1, 2], ':a'));
    }

    public function testIdsDropsNonPositiveValues(): void
    {
        self::assertSame([1, 5 => 7], QueryUtil::ids([1, 0, -3, '', null, 7]));
        self::assertSame([3], QueryUtil::ids(3));
        self::assertSame([], QueryUtil::ids(0));
    }
}
