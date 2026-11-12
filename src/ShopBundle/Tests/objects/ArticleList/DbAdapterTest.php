<?php

namespace ChameleonSystem\ShopBundle\Tests\objects\ArticleList;

use ChameleonSystem\ShopBundle\objects\ArticleList\DatabaseAccessLayer\DbAdapter;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class DbAdapterTest extends TestCase
{
    public function testSortLabelsUseTranslatedRecordValues(): void
    {
        $this->assertSortLabels(
            ['4' => 'Ascending Price', '1' => 'Alphabetical'],
            ['4' => 'Aufsteigender Preis', '1' => 'Alphabetisch']
        );
    }

    public function testBaseLanguageLabelsRemainUnchangedForSingleLanguageShops(): void
    {
        $labels = ['4' => 'niedrigster Preis zuerst', '1' => 'Artikelname'];
        $this->assertSortLabels($labels, $labels);
    }

    public function testLabelsResolvedByTheRecordFallbackArePreserved(): void
    {
        // The record loader supplies the base label when the selected language has no translation.
        $labels = ['4' => 'Ascending Price', '1' => 'Alphabetical'];
        $this->assertSortLabels($labels, $labels);
    }

    public function testEmptyConfigurationDoesNotLoadSortRecords(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('fetchAllAssociative')
            ->with(self::isString(), ['configurationId' => 'empty'])
            ->willReturn([]);
        $adapter = $this->getMockBuilder(DbAdapter::class)->onlyMethods(['getSortTypeFromId'])->getMock();
        $adapter->expects(self::never())->method('getSortTypeFromId');
        $adapter->setDatabaseConnection($connection);

        self::assertSame([], $adapter->getSortListForConfiguration('empty'));
    }

    private function assertSortLabels(array $baseLabels, array $resolvedLabels): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('fetchAllAssociative')
            ->with(self::isString(), ['configurationId' => 'catalog'])
            ->willReturn([
                ['id' => '4', 'name' => $baseLabels['4']],
                ['id' => '1', 'name' => $baseLabels['1']],
            ]);
        $adapter = $this->getMockBuilder(DbAdapter::class)->onlyMethods(['getSortTypeFromId'])->getMock();
        $adapter->expects(self::exactly(2))->method('getSortTypeFromId')
            ->willReturnCallback(static function ($id) use ($resolvedLabels) {
                return (object) ['fieldNamePublic' => $resolvedLabels[$id]];
            });
        $adapter->setDatabaseConnection($connection);

        // Keep the configured order and IDs; only use the labels resolved by the native record loader.
        self::assertSame([
            ['id' => '4', 'name' => $resolvedLabels['4']],
            ['id' => '1', 'name' => $resolvedLabels['1']],
        ], $adapter->getSortListForConfiguration('catalog'));
    }
}
