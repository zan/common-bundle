<?php

namespace Zan\CommonBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Zan\CommonBundle\Util\ZanSql;

class ZanSqlTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->connection->executeStatement('CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT)');
        $this->connection->insert('items', ['id' => 1, 'name' => "O'Reilly"]);
        $this->connection->insert('items', ['id' => 2, 'name' => 'Second']);
        $this->connection->insert('items', ['id' => 3, 'name' => 'Excluded']);
    }

    protected function tearDown(): void
    {
        $this->connection->close();
    }

    public function testQueriesBindParametersAndReturnRows(): void
    {
        $params = ['excludedName' => 'Excluded'];
        $query = 'SELECT name, id FROM items WHERE name <> :excludedName ORDER BY id DESC';
        $firstRow = ['name' => 'Second', 'id' => 2];
        $secondRow = ['name' => "O'Reilly", 'id' => 1];

        self::assertSame([$firstRow, $secondRow], ZanSql::toArray($this->connection, $query, $params));
        self::assertSame(['Second', "O'Reilly"], ZanSql::toFlatArray($this->connection, $query, $params));
        self::assertSame($firstRow, ZanSql::singleRow($this->connection, $query, $params));
        self::assertSame('Second', ZanSql::singleValue($this->connection, $query, $params));
    }

    public function testQueriesReturnEmptyResultsWhenNothingMatches(): void
    {
        $query = 'SELECT name FROM items WHERE id = :id';
        $params = ['id' => 100];

        self::assertSame([], ZanSql::toArray($this->connection, $query, $params));
        self::assertSame([], ZanSql::toFlatArray($this->connection, $query, $params));
        self::assertSame([], ZanSql::singleRow($this->connection, $query, $params));
        self::assertNull(ZanSql::singleValue($this->connection, $query, $params));
    }

    public function testInFromArrayQuotesValues(): void
    {
        $values = ZanSql::inFromArray(["O'Reilly", 'Missing'], $this->connection);

        self::assertSame(["O'Reilly"], ZanSql::toFlatArray($this->connection, "SELECT name FROM items WHERE name IN ($values)"));
    }
}
