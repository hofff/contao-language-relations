<?php

declare(strict_types=1);

namespace Hofff\Contao\LanguageRelations\Test\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use Doctrine\DBAL\Schema\View;
use Hofff\Contao\LanguageRelations\Database\Schema;
use Hofff\Contao\LanguageRelations\Migration\ViewsMigration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocatorInterface;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

use function count;

#[CoversClass(ViewsMigration::class)]
final class ViewsMigrationTest extends TestCase
{
    private const PATH = '/bundle/';

    private Connection&MockObject $connection;

    private Filesystem&MockObject $filesystem;

    private FileLocatorInterface&MockObject $fileLocator;

    protected function setUp(): void
    {
        $this->connection  = $this->createMock(Connection::class);
        $this->filesystem  = $this->createMock(Filesystem::class);
        $this->fileLocator = $this->createMock(FileLocatorInterface::class);
        $this->fileLocator->method('locate')->with('@HofffContaoLanguageRelationsBundle')->willReturn(self::PATH);
    }

    public function testShouldRunUntilMarkerFileExists(): void
    {
        $this->filesystem
            ->method('exists')
            ->with(self::PATH . ViewsMigration::INSTALLED_FILE)
            ->willReturnOnConsecutiveCalls(false, true);

        $migration = $this->migration();

        self::assertTrue($migration->shouldRun());
        self::assertFalse($migration->shouldRun());
    }

    public function testRunRecreatesAllViewsAndWritesMarker(): void
    {
        $schemaManager = $this->createMock(AbstractSchemaManager::class);
        $this->connection->method('getSchemaManager')->willReturn($schemaManager);

        $expected = $this->viewNames();
        $dropped  = [];
        $created  = [];
        $schemaManager->method('dropView')->willReturnCallback(static function (string $name) use (&$dropped): void {
            $dropped[] = $name;
        });
        $schemaManager->method('createView')->willReturnCallback(static function (View $view) use (&$created): void {
            $created[] = $view->getName();
        });
        $this->filesystem
            ->expects(self::once())
            ->method('dumpFile')
            ->with(self::PATH . ViewsMigration::INSTALLED_FILE, self::isType('string'));

        $result = $this->migration()->run();

        self::assertTrue($result->isSuccessful());
        self::assertSame($expected, $dropped);
        self::assertSame($expected, $created);
    }

    public function testRunCreatesViewsThatDoNotExistYet(): void
    {
        $schemaManager = $this->createMock(AbstractSchemaManager::class);
        $this->connection->method('getSchemaManager')->willReturn($schemaManager);
        $schemaManager->method('dropView')->willThrowException($this->createStub(Exception::class));
        $schemaManager->expects(self::exactly(count($this->viewNames())))->method('createView');

        self::assertTrue($this->migration()->run()->isSuccessful());
    }

    public function testRunSucceedsOnReadOnlyFilesystem(): void
    {
        $schemaManager = $this->createMock(AbstractSchemaManager::class);
        $this->connection->method('getSchemaManager')->willReturn($schemaManager);
        $this->filesystem->method('dumpFile')->willThrowException(new IOException('read only'));

        self::assertTrue($this->migration()->run()->isSuccessful());
    }

    /** @return list<string> */
    private function viewNames(): array
    {
        $names = [];
        foreach ((new Schema())->views() as $view) {
            $names[] = $view->getName();
        }

        return $names;
    }

    private function migration(): ViewsMigration
    {
        return new ViewsMigration($this->connection, new Schema(), $this->filesystem, $this->fileLocator);
    }
}
