<?php

declare(strict_types=1);

namespace Hector\Skills\Tests;

use ErrorException;
use Hector\Connection\Connection;
use Hector\Connection\Log\LogEntry;
use Hector\Connection\Log\Logger;
use Hector\Orm\Orm;
use Hector\Schema\Generator\Sqlite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Runs every PHP example of the reference files against the installed Hector ORM version.
 *
 * Each example has a scenario in tests/examples/<reference>.php, keyed by the position of the example
 * in its file. A scenario defines the variables the example expects, runs it with eval() so both share
 * one scope, and asserts on the result. Examples declare classes with the same names, so each test runs
 * in its own process.
 */
#[RunTestsInSeparateProcesses]
final class ExamplesTest extends TestCase
{
    private const REFERENCES = __DIR__ . '/../skills/hectororm/references';

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->temporaryFiles);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function examples(): iterable
    {
        foreach (glob(self::REFERENCES . '/*.md') as $file) {
            $reference = basename($file, '.md');
            foreach (array_keys(self::blocks($reference)) as $number) {
                yield "$reference #$number" => [$reference, $number];
            }
        }
    }

    #[DataProvider('examples')]
    public function testExample(string $reference, int $number): void
    {
        $scenarios = $this->scenarios($reference);
        self::assertArrayHasKey($number, $scenarios, "Add a scenario for example #$number of $reference.md");

        // A warning or a deprecation raised by an example is a failure, unless silenced with "@".
        $errorReporting = error_reporting(E_ALL);
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (0 === (error_reporting() & $severity)) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            $scenarios[$number](self::blocks($reference)[$number]);
        } finally {
            restore_error_handler();
            error_reporting($errorReporting);
        }
    }

    public function testEveryScenarioHasAnExample(): void
    {
        foreach (glob(__DIR__ . '/examples/*.php') as $file) {
            $reference = basename($file, '.php');
            self::assertSame(
                [],
                array_keys(array_diff_key($this->scenarios($reference), self::blocks($reference))),
                "Scenarios of $reference.php without an example",
            );
        }
    }

    /**
     * @return array<int, string> PHP examples in the project namespace, keyed from 1
     */
    private static function blocks(string $reference): array
    {
        $file = self::REFERENCES . "/$reference.md";
        if (!is_file($file)) {
            return [];
        }

        preg_match_all('/^ *```php\R(.*?)^ *```\h*$/ms', file_get_contents($file), $blocks);
        $blocks = array_map(static fn(string $code): string => "namespace Example;\n" . $code, $blocks[1]);

        return [] === $blocks ? [] : array_combine(range(1, count($blocks)), $blocks);
    }

    /**
     * @return array<int, callable(string): void>
     */
    private function scenarios(string $reference): array
    {
        $file = __DIR__ . "/examples/$reference.php";

        // Scenarios are closures created here, so they can call the helpers and assertions below.
        return is_file($file) ? require $file : [];
    }

    private function connect(string $dsn = 'sqlite::memory:'): Connection
    {
        $connection = new Connection($dsn, logger: new Logger());
        $connection->execute('PRAGMA foreign_keys = ON');

        return $connection;
    }

    /**
     * An in-memory billing database, without the ORM.
     */
    private function database(): Connection
    {
        $connection = $this->connect();
        $connection->getPdo()->exec(file_get_contents(__DIR__ . '/fixtures/schema.sql'));

        return $connection;
    }

    /**
     * A billing database in a file, for examples that open their own connection from a DSN.
     */
    private function databaseDsn(): string
    {
        $this->temporaryFiles[] = $path = tempnam(sys_get_temp_dir(), 'hector-skills-');
        $this->connect("sqlite:$path")->getPdo()->exec(file_get_contents(__DIR__ . '/fixtures/schema.sql'));

        return "sqlite:$path";
    }

    /**
     * The billing database with the ORM initialized on it.
     */
    private function orm(): Connection
    {
        $connection = $this->database();
        new Orm($connection, (new Sqlite($connection))->generateSchemas('main'));

        return $connection;
    }

    /**
     * @return list<string> Statements executed since the given log position
     */
    private function statements(Connection $connection, int $since = 0): array
    {
        $statements = [];
        foreach (array_slice($connection->getLogger()->getLogs(), $since) as $entry) {
            if (LogEntry::TYPE_QUERY === $entry->getType()) {
                $statements[] = $entry->getStatement();
            }
        }

        return $statements;
    }
}
