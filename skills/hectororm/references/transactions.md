# Transactions and concurrency

Name the invariant and the rows it covers. Prefer a single guarded update for a single transition.
For dependent writes use `Connection::transaction()` on their connection or `Orm::get()->transaction()`
for ORM work (since 1.6). The ORM wraps every registered connection; commits across connections are
**not atomic**. Keep an invariant on one transactional database.

## One repeatable unit of work

This example records a full payment on an open invoice. `$recordPayment` writes through the same
connection, and `$notify` is an in-process notification. Throw if a required step fails: returning
`false` from the callback still commits.

```php
use Hector\Orm\Orm;

$connection = Orm::get()->getConnection();
$connection->transaction(function () use (
    $connection, $accountId, $invoiceId, $recordPayment, $notify
): void {
    $changed = Invoice::query()
        ->where('account_id', $accountId)
        ->where('invoice_id', $invoiceId)
        ->where('status', InvoiceStatus::Open)
        ->update(['status' => InvoiceStatus::Paid]);

    if ($changed !== 1) {
        throw new \DomainException('Invoice unavailable for payment');
    }
    $recordPayment($invoiceId);
    $connection->afterCommit(fn() => $notify($invoiceId));
}, attempts: 3);
```

The guarded write bypasses entity hooks and version checks. If these are required, read a scoped entity
under a lock, validate its state, then `save()` it. Keep raw SQL, builder writes and entity operations
on the connection that owns the transaction.

## Lock only the rows needed

- On a supporting engine, use `Invoice::query()->where('account_id', $accountId)->forUpdate()
  ->findOrFail($invoiceId)` inside the transaction before deciding from current values. `forShare()`
  requests a shared lock (both since 1.7). SQLite emits neither row lock.
- All writers should acquire resources in the same order, e.g. account first, then invoices in ascending
  ID order. Keep locks short. A unique constraint protects against conflicting inserts of an absent row.
- `skipLocked: true` suits competing queue consumers, not a required lookup. Unsupported drivers can
  fall back to waiting. Check the actual executed SQL. Locks do not cover pagination, `count()`,
  `exists()` or the extra queries issued by `with()`.

## Savepoints, retries and side effects

- A nested `transaction()` creates a savepoint. Catch a recoverable failure **outside** that inner call
  to continue the outer work. Let it propagate to discard the whole operation. An inner commit is not
  durable on its own. Avoid DDL with implicit commits.
- `attempts` counts the initial run. Only the outer transaction retries recognized transient failures
  (e.g. deadlock or lock timeout). Load or create entities inside each attempt: database rollback does
  not generally restore PHP objects. Discard failed instances.
- `afterCommit()` runs after the outer commit, or immediately without a transaction. Rolled-back callbacks
  are discarded. A callback failure occurs after commit; do not replay the payment. For guaranteed
  delivery, write an outbox record inside the transaction and publish it idempotently.

## Verify

Fail the second write and check the first change and notification are absent. Repeat a successful
request and assert one payment. Exercise contention with two independent connections on the target
engine, including the wait/skip behavior and retry limit.

Documentation: https://gethectororm.com/docs/1.x/components/connection
