<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Persistence;

use PhpDb\Adapter\AdapterInterface;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use PhpDb\Sql\PreparableSqlInterface;
use PhpDb\Sql\Sql;

use function is_array;

/**
 * Queries on the site's database, built with php-db's Sql and run on the
 * connection as it is, so a write made inside a transaction someone else
 * began, such as a record's save, joins it.
 */
final readonly class SqlRows
{
    public Sql $sql;

    public function __construct(
        private AdapterInterface $database,
    ) {
        $this->sql = new Sql($database);
    }

    /**
     * The id the database gave the row last inserted.
     */
    public function lastId(): int
    {
        return (int) $this->database->getDriver()->getLastGeneratedValue();
    }

    /**
     * The rows a query reads.
     *
     * @return list<array<array-key, mixed>>
     *
     * @throws SqlRuntimeException When the query can't be run.
     *
     * @mago-expect analysis:mixed-assignment A result's rows are untyped; each is checked before use.
     */
    public function rows(PreparableSqlInterface $query): array
    {
        $rows = [];
        foreach ($this->sql->prepareStatementForSqlObject($query)->execute() ?? [] as $row) {
            $rows[] = is_array($row) ? $row : [];
        }

        return $rows;
    }

    /**
     * Runs a query that writes.
     *
     * @throws SqlRuntimeException When the query can't be run.
     */
    public function run(PreparableSqlInterface $query): void
    {
        $this->sql->prepareStatementForSqlObject($query)->execute();
    }
}
