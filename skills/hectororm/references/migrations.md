# Changing the database schema

Migrations come from `hectororm/migration` (since 1.3). A migration describes its changes on a `Plan`, and a
compiler turns the plan into the SQL of the connected engine.

## Before writing

1. Find how the project runs migrations: the directory, the naming of the files, the script or command that
   calls the runner. Follow it. If there is none, see "Running" below.
2. Read the current definition of the tables you change.

## Write the migration

With a `DirectoryProvider`, each file returns a migration instance or class name. Its identifier is
the relative path without the extension. Do not rename applied files. Prefix new names with a timestamp:
`20260301120000_create_reminder.php`.

```php
use Hector\Migration\ReversibleMigrationInterface;
use Hector\Schema\Index;
use Hector\Schema\Plan\Plan;

return new class implements ReversibleMigrationInterface {
    public function up(Plan $plan): void
    {
        $plan->create('reminder')
            ->addColumn('reminder_id', 'INTEGER', autoIncrement: true)
            ->addColumn('invoice_id', 'INTEGER')
            ->addColumn('sent_at', 'DATETIME', nullable: true)
            ->addIndex('PRIMARY', ['reminder_id'], Index::PRIMARY)
            ->addIndex('reminder_invoice', ['invoice_id'])
            ->addForeignKey('fk_reminder_invoice', ['invoice_id'], 'invoice', ['invoice_id']);
    }

    public function down(Plan $plan): void
    {
        $plan->drop('reminder');
    }
};
```

- Prefer a direct chain for a simple table definition. Without a callback, `create()` and `alter()`
  return the table operation. `addColumn()` returns that same operation, so pass column options as
  named arguments, not `->nullable()` or `->default()` setters. Use a callback for conditional changes
  or when the project already uses that form.
- **`addColumn()` creates a `NOT NULL` column unless you pass `nullable: true`.** On a table that already
  has rows, give a `default:` or make the column nullable, fill it, then tighten it in a later migration.
- Implement `ReversibleMigrationInterface` whenever the change can be undone. Use `MigrationInterface`
  alone for a change that destroys data, and say so in the migration.
- Group changes to one table, e.g. `$plan->alter('invoice')->addColumn('due_date', 'DATE', nullable: true)`.
- Match the referenced column type and index, choose FK actions and declare parents first. SQLite can
  inline the FK where MySQL emits a separate `ALTER TABLE`.
- For what the plan cannot express, use `$plan->raw('...')`.

Operations and options (indexes, checks, generated columns, views, data migration):
https://gethectororm.com/docs/1.x/components/plan

## Copying existing data

For a one-time copy of all rows between two existing tables, map **source to target** explicitly:

```php
$plan->migrate('legacy_invoice', 'invoice_archive', [
    'id' => 'invoice_id',
    'account_id' => 'account_id',
    'amount' => 'total_cents',
]);
```

This compiles to `INSERT … SELECT`. Confirm units, target defaults and uniqueness first. Compare
row counts and per-account totals before retiring the source. For a resumable transformation or a
large online backfill, use a separate job (`batch.md`) between schema changes.

## Running

Choose a provider for discovery and a tracker for durable application history. `DirectoryProvider`
suits migration files, `Psr4Provider` suits autoloaded classes and `ArrayProvider` suits an explicit
test set. Prefer `DbTracker` on the same connection (requires `hectororm/query`) so tracking can
participate in transactional DDL. Use `FileTracker` or `FlysystemTracker` only with persistent storage
shared by all runners for that database.

```php
use Hector\Migration\MigrationRunner;
use Hector\Migration\Provider\DirectoryProvider;
use Hector\Migration\Tracker\DbTracker;
use Hector\Schema\Plan\Compiler\AutoCompiler;

$runner = new MigrationRunner(
    provider: new DirectoryProvider(__DIR__ . '/migrations'),
    tracker: new DbTracker($connection),
    compiler: new AutoCompiler($connection),
    connection: $connection,
);

$status = $runner->getStatus(); // identifier => applied or not
$pending = $runner->up(dryRun: true);
```

- The dry run returns migration IDs and skips executing the plan and marking it applied. It still runs
  migration code and dispatches events; reading `DbTracker` can create the tracking table. Pass a PSR-3
  `logger:` to the runner to see the compiled SQL at debug level.
- Run `$runner->up()` to apply pending migrations. `$runner->down()` reverts one step by default.
- **SQLite:** most alterations rebuild the table and need the current schema. Pass
  `schema: (new \Hector\Schema\Generator\Sqlite($connection))->generateSchema('main')` to the runner.
- **MySQL and MariaDB:** a schema statement commits implicitly. A migration that fails halfway leaves its
  first statements applied and stays pending. Keep each migration to one change.
- The runner has no global lock. Run migrations from one process at a time.
- For PSR-14 instrumentation, pass `eventDispatcher:` to the runner. `MigrationBeforeEvent` can
  stop a migration; use `MigrationAfterEvent` and `MigrationFailedEvent` for timing and outcomes.
  Keep dry-run events separate from applied migration history.

## After the schema changed

- **Entities.** Update type attributes, magic entity PHPDoc and classic entity properties to match the
  new schema.
- **Deployment.** Refresh schema metadata and long-running workers as part of the rollout.

## Verify

On a copy of the target engine: run `up()`, check `getStatus()` and the table, then `down()` and `up()`
again for reversible changes. Check indexes, foreign keys and existing row values, not just migration IDs.
For irreversible changes, test the restore or forward-repair procedure instead.

Documentation: https://gethectororm.com/docs/1.x/components/migration
