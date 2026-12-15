<?php

declare(strict_types=1);

namespace Hofff\Contao\LanguageRelations\Test\Database;

use Hofff\Contao\LanguageRelations\Database\Schema;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function ltrim;

#[CoversClass(Schema::class)]
final class SchemaTest extends TestCase
{
    public function testProvidesAllViews(): void
    {
        $views = [];
        foreach ((new Schema())->views() as $view) {
            $views[$view->getName()] = $view->getSql();
        }

        self::assertSame(
            [
                'hofff_language_relations_page_item',
                'hofff_language_relations_page_relation',
                'hofff_language_relations_page_aggregate',
                'hofff_language_relations_page_tree',
            ],
            array_keys($views),
        );

        foreach ($views as $sql) {
            self::assertStringStartsWith('SELECT', ltrim($sql));
        }
    }
}
