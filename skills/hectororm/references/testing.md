# Isolated persistence tests

Use the project's existing test runner and fixtures. Test the observable contract at the lowest level
that exercises it. A mocked builder cannot establish what SQL, casts or locks the driver uses.

| Contract | Smallest useful test |
|---|---|
| Custom conversion | Call both type methods with valid, invalid, nullable and boundary values. |
| Mapping and events | Load, save, inspect raw storage, reload and check a second unchanged save. |
| Repository | Seed two accounts, matched and excluded rows, a missing key and ordering ties. Assert the public shape, types and scope. |
| Relationships | Compare lazy and eager results; assert query counts and inspect child and pivot rows after removal. |
| Transactions | Inject failure after the first write. Check the stored rows and callbacks after rollback. |
| Migrations | Start from the previous schema with data; check `up`, constraints, tracker, reversible `down` and reapplication. |

## Fixture lifetime

For fast mapping and repository checks, bootstrap once per test process as in `bootstrap.md`. Use a
dedicated database. On SQLite enable foreign keys and load the schema before ORM discovery on the same
connection. For ordinary data tests, open a transaction before seeding and roll it back in teardown.
Discard PHP objects between tests. Isolate tests that need a different ORM or schema in a fresh process.

Example in a PHPUnit-style test, with account 1 owning invoice 1 and account 2 owning invoice 5.
The repository returns `?Invoice` and the UUID is stored as text:

```php
$connection->beginTransaction();
try {
    $invoice = Invoice::findOrFail(1);
    self::assertFalse($invoice->isAltered());
    self::assertNull($repository->findByUuid(2, $invoice->invoice_uuid));

    $invoice->metadata = ['po' => 'PO-99'];
    $invoice->save();
    $row = $connection->fetchOne(
        'SELECT metadata FROM invoice WHERE invoice_id = :id',
        ['id' => 1],
    );
    self::assertSame(['po' => 'PO-99'], json_decode($row['metadata'], true, 512, JSON_THROW_ON_ERROR));
    self::assertSame($invoice->metadata, $repository->findByUuid(1, $invoice->invoice_uuid)->metadata);
} finally {
    $connection->rollBack(allTransactions: false); // since 1.6, this level only
}
```

Do not wrap a test in a rollback transaction if it needs a **real outer commit**, independent sessions,
transaction retries, DDL or `afterCommit()` delivery. Use disposable schemas or explicit cleanup instead.
Allocate separate databases per parallel test worker.

## Where SQLite is insufficient

Use the deployment engine for decimal precision, collations, date/time storage, generated SQL, execution
plans, upsert conflict selection and DDL behavior. For row locks, connect twice to the **same** test database.
Commit the fixture first. Hold a lock on connection A, attempt the competing read or update on B with a
bounded wait, release A and check the final state. A nested call on A tests savepoints, not contention.

Documentation: https://gethectororm.com/docs/1.x/components/connection
