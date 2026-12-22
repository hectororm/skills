<?php

declare(strict_types=1);

use Hector\Connection\Connection;
use Hector\Migration\MigrationInterface;
use Hector\Migration\MigrationRunner;
use Hector\Migration\Provider\ArrayProvider;
use Hector\Migration\Tracker\DbTracker;
use Hector\Schema\Generator\Sqlite;
use Hector\Schema\Plan\Compiler\AutoCompiler;
use Hector\Schema\Plan\Plan;

$runner = static fn(Connection $connection, MigrationInterface $migration): MigrationRunner => new MigrationRunner(
    provider: new ArrayProvider(['20260301120000_example' => $migration]),
    tracker: new DbTracker($connection),
    compiler: new AutoCompiler($connection),
    connection: $connection,
    schema: (new Sqlite($connection))->generateSchema('main'),
);
$tables = static fn(Connection $connection): array => array_column(
    $connection->fetchAll("SELECT name FROM sqlite_master WHERE type = 'table'"),
    'name',
);

return [
    1 => function (string $code) use ($runner, $tables): void {
        $connection = $this->database();

        $migration = eval($code);

        $runner($connection, $migration)->up();
        self::assertContains('reminder', $tables($connection));
        $connection->execute('INSERT INTO reminder (invoice_id) VALUES (1)');
        self::assertSame(
            ['reminder_id' => 1, 'invoice_id' => 1, 'sent_at' => null],
            $connection->fetchOne('SELECT * FROM reminder'),
        );

        $runner($connection, $migration)->down();
        self::assertNotContains('reminder', $tables($connection));
    },
    2 => function (string $code) use ($runner): void {
        $connection = $this->database();
        $migration = new class ($code) implements MigrationInterface {
            public function __construct(private string $code)
            {
            }

            public function up(Plan $plan): void
            {
                eval($this->code);
            }
        };

        $runner($connection, $migration)->up();

        self::assertSame(
            [
                ['invoice_id' => 901, 'account_id' => 1, 'total_cents' => 1500],
                ['invoice_id' => 902, 'account_id' => 2, 'total_cents' => 700],
            ],
            $connection->fetchAll('SELECT * FROM invoice_archive ORDER BY invoice_id'),
        );
    },
    3 => function (string $code) use ($tables): void {
        $connection = $this->database();

        // __DIR__ in the example is this directory: it discovers tests/examples/migrations/.
        eval($code);

        self::assertSame(['20260301120000_create_note' => false], $status);
        self::assertSame(['20260301120000_create_note'], $pending);
        self::assertNotContains('note', $tables($connection), 'A dry run does not execute the plan');
    },
];
