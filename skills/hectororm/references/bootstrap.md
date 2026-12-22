# Bootstrapping Hector

Find the application entry points (web, CLI, worker and tests) and the existing framework integration
or service definitions. Configure those first. Reuse the initialized instance through `Orm::get()`.

## Choose the entry point

- `hectororm/connection` alone: create or inject a `Hector\Connection\Connection` for bound SQL.
- `hectororm/query`: pass that connection to `new Hector\Query\QueryBuilder($connection)` for each
  operation. Pagination also needs `hectororm/pagination`.
- `hectororm/migration`: run the runner against the connection before discovering the entity schema.
- `hectororm/orm` or the full distribution: initialize the ORM once for entity access. Check that the
  matching PDO driver is installed in the runtime that actually serves the application.

## Initialize the ORM

Use the application's DSN and credentials. `$database` is the schema to discover: the database name on
MySQL or MariaDB, `main` on SQLite. `$cache` below is a PSR-16 cache scoped to this database and
environment, or `null`.

```php
use Hector\Connection\Connection;
use Hector\Orm\OrmFactory;

$connection = new Connection($dsn, $username, $password);
$orm = OrmFactory::orm(
    options: ['schemas' => [$database]],
    connection: $connection,
    cache: $cache,
);
```

Pass the application's PSR-14 dispatcher as `eventDispatcher:` when listeners are required. On 1.7+,
check the connection's `timezone:` against the stored dates and the database session. Changing how
existing timestamps are interpreted needs a data check.

The factory discovers MySQL, MariaDB and SQLite schemas. For another driver it throws an `OrmException`;
the standalone query builder remains usable there.

## SQLite

- Run `$connection->execute('PRAGMA foreign_keys = ON')` on each new connection.
- Run migrations or load fixtures on the connection **before** the factory discovers the schema.
- `sqlite::memory:` belongs to one connection. Reopening the DSN creates a different database.
- On 1.7.0 and earlier the factory fails on SQLite. Pass a generated container to the constructor
  instead: `new Orm($connection, (new \Hector\Schema\Generator\Sqlite($connection))->generateSchemas('main'))`.

## Multiple databases or a replica?

- **Separate databases:** give each `Connection` a unique `name:`. Pass
  `new \Hector\Connection\ConnectionSet($primary, $archive)` to `Orm` with a schema container
  covering both connections. Map the archive explicitly, e.g.
  `#[Orm\Table('invoice', schema: 'billing', connection: 'archive')]`. For standalone queries
  use `$connections->getConnection('archive')`. See `transactions.md` for commit boundaries.
- **Read replica of the same database:** use one `Connection` with the writer DSN and `readDsn:`
  for the reader. Reads inside a Hector transaction use the writer. Outside it, allow for replication
  lag, including immediately after commit. If a read must see a write, keep it in the same transaction
  or use a writer-only connection.

## Driver capabilities

Prefer `$connection->getDriverInfo()->getCapabilities()` over parsing server versions. Check
`hasLockAndSkip()` for a work queue, `hasTransactionalDdl()` for a migration or `hasUpsert()`
(since 1.7) for imports. If the operation requires a guarantee the driver lacks, choose an explicit
alternative or reject the operation. Test the chosen path on the deployment engine.

## Lifetime and verification

- Register custom types and listeners before the first entity access.
- The factory caches the schema container under `OrmFactory::CACHE_ORM_KEY`. Invalidate this key in
  the relevant namespace after schema changes. With a framework integration, use its cache command
  instead of deleting the key yourself.
- Check a known table via `$orm->getSchemaContainer()->getTable('invoice')`, then load a fixture through
  the entity. Test both a cold start and a cache hit, including CLI and worker entry points.

Documentation: https://gethectororm.com/docs/1.x/integration/framework and
https://gethectororm.com/docs/1.x/orm/cache
