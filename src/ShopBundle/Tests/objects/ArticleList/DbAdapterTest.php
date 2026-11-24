<?php

namespace ChameleonSystem\ShopBundle\Tests\objects\ArticleList;

use ChameleonSystem\ShopBundle\objects\ArticleList\DatabaseAccessLayer\DbAdapter;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

/**
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
final class DbAdapterTest extends TestCase
{
    protected function setUp(): void
    {
        class_alias(SortTypeRecordStub::class, 'TdbShopModuleArticlelistOrderby');
    }

    public function testSortLabelsUseRecordsCreatedFromCompleteRows(): void
    {
        $rows = [
            ['id' => '4', 'name_public' => 'Ascending Price', 'name_public__de' => 'Aufsteigender Preis'],
            ['id' => '1', 'name_public' => 'Alphabetical', 'name_public__de' => 'Alphabetisch'],
        ];
        SortTypeRecordStub::$records = [
            '4' => (object) ['id' => '4', 'fieldNamePublic' => 'Aufsteigender Preis'],
            '1' => (object) ['id' => '1', 'fieldNamePublic' => 'Alphabetisch'],
        ];

        self::assertSame([
            ['id' => '4', 'name' => 'Aufsteigender Preis'],
            ['id' => '1', 'name' => 'Alphabetisch'],
        ], $this->createAdapter($rows)->getSortListForConfiguration('catalog'));
        self::assertSame($rows, SortTypeRecordStub::$loadedRows);
    }

    public function testEmptyConfigurationDoesNotCreateRecords(): void
    {
        self::assertSame([], $this->createAdapter([])->getSortListForConfiguration('catalog'));
        self::assertSame([], SortTypeRecordStub::$loadedRows);
    }

    private function createAdapter(array $rows): DbAdapter
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('fetchAllAssociative')
            ->with(self::callback(static function (string $query): bool {
                return str_contains($query, 'SELECT `shop_module_articlelist_orderby`.*')
                    && str_contains($query, '`source_id` = :configurationId')
                    && str_contains($query, 'ORDER BY `shop_module_articlelist_orderby`.`position` ASC');
            }), ['configurationId' => 'catalog'])
            ->willReturn($rows);
        $adapter = new DbAdapter();
        $adapter->setDatabaseConnection($connection);

        return $adapter;
    }
}

final class SortTypeRecordStub
{
    public static array $records = [];
    public static array $loadedRows = [];

    public static function GetNewInstance(array $row): object
    {
        self::$loadedRows[] = $row;

        return self::$records[$row['id']];
    }
}
