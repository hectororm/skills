# Saving and deleting data

Hector has two kinds of writes. An **entity write** (`save()`, `delete()`) carries the entity lifecycle. A
**builder write** (`update()`, `delete()`, `upsert()` on a builder) is one SQL statement that bypasses
entities. Choose by what the operation must guarantee.

## Choose each write

| The operation                                          | Use                                                           |
|--------------------------------------------------------|---------------------------------------------------------------|
| Create or change one business record                   | `$entity->save()`                                             |
| Delete one business record                             | `$entity->delete()`                                           |
| Several writes that must succeed or fail together      | `Orm::get()->transaction(...)` (since 1.6)                    |
| Add to or subtract from a counter, stock or total      | builder `update(['col' => new Increment($n)])` (since 1.6)    |
| Change a row only if it is still in an expected state  | builder `->where(...)->update([...])`, then test the count    |
| Change or delete many rows at once                     | builder `->where(...)->update([...])` / `->delete()`          |
| Insert rows or update the ones that exist (import)     | builder `upsert()` (since 1.7)                                |

An entity write converts values through the column types, dispatches the save and delete events, sets the
generated key on a new entity and, when the entity declares `#[Orm\Version]` (since 1.7), detects a
concurrent modification. Use it by default.

## Create, edit and delete one record

For the string UUID mapping in `entity.md`, assign validated values and take the account from the
authorized context. The first save supplies the generated ID:

```php
$invoice = new Invoice();
$invoice->account_id = $accountId;
$invoice->invoice_uuid = $uuid;
$invoice->number = $number;
$invoice->status = InvoiceStatus::Draft;
$invoice->total_cents = $totalCents;
$invoice->issued_at = $issuedAt;
$invoice->save();
$invoiceId = $invoice->invoice_id;
```

For a later edit, load the existing entity within scope. Reuse its identity and conversions:

```php
$invoice = Invoice::query()->where('account_id', $accountId)->findOrFail($invoiceId);
$invoice->number = $newNumber;
if ($invoice->isAltered('number')) {
    $invoice->save();
}
```

`isAltered()` compares local values with the loaded state. It does not check concurrent edits.
Call `$invoice->refresh()` to reread the row after an external change **only if pending edits can
be discarded**.

For a separate delete request, apply the same scope and the deletion policy:

```php
$draft = Invoice::query()
    ->where('account_id', $accountId)
    ->where('status', InvoiceStatus::Draft)
    ->findOrFail($invoiceId);
$draft->delete();
```

If another writer can change the status between read and delete, use a locking read in a transaction
or a guarded builder delete when the lifecycle is unnecessary.

## What a builder write bypasses

- **Events.** No save or delete event is dispatched.
- **Optimistic locking.** The version column is neither checked nor incremented.
- **Loaded entities.** They keep their old values; call `$entity->refresh()` if they are used afterwards.
- **Type conversion.** Values are bound as given. A backed enum case works, and since 1.7 a
  `DateTimeInterface`. Supply other values in their stored form or use an entity write for mapped types.

## Atomic changes

Do not read a value, change it in PHP and save it when other requests can do the same: one of the changes
is lost. Let the database do it in one statement:

```php
use Hector\Query\Statement\Increment;

Invoice::query()
    ->where('account_id', $accountId)
    ->where('invoice_id', $invoiceId)
    ->update(['total_cents' => new Increment($lateFeeCents)]);
```

`Decrement` exists as well. To change a row only if it is still in the expected state, put the state in the
conditions and test the number of affected rows:

```php
$affected = Invoice::query()
    ->where('account_id', $accountId)
    ->where('invoice_id', $invoiceId)
    ->where('status', InvoiceStatus::Open)
    ->update(['status' => InvoiceStatus::Void]);

if (0 === $affected) {
    // Missing, outside scope or no longer open. Do not perform dependent writes.
}
```

When the decision needs the whole current row, see `transactions.md` for locking reads. A row count of
zero is not a universal missing-row test: some drivers count only changed rows.

## Optimistic locking (since 1.7)

For edits based on an earlier read, declare `#[Orm\Version('version')]` on the class, backed by a
non-null integer column. Use `@property-read int|null $version` on a magic entity or
`public ?int $version = null;` on a classic one. Backfill existing rows first.
Let Hector initialize and advance it. For a version supplied by a client:

```php
$invoice = Invoice::query()->where('account_id', $accountId)->findOrFail($invoiceId);
$invoice->expectVersion($submittedVersion);
$invoice->number = $newNumber;
$invoice->save();
```

Handle `Hector\Orm\Exception\OptimisticLockException` as a conflict. It can occur at `expectVersion()`
or at write time. Do not reload and blindly overwrite the newer edit. All competing writers must
participate in versioning.

## Upsert (since 1.7)

For a table with a unique `(account_id, external_id)` key, put both values in every input row. Use a
fresh builder; a `where()` scope is not a conflict key.

```php
use Hector\Query\QueryBuilder;

(new QueryBuilder($connection))->from('import_line')->upsert(
    $rows,
    uniqueBy: ['account_id', 'external_id'],
    update: ['amount_cents'],
);
```

Omitting `update` updates all inserted non-conflict columns; `update: []` keeps existing values.
MySQL/MariaDB can match **any** unique index, regardless of `uniqueBy`. Check every unique constraint
for cross-account collisions. Verify server support and final row values rather than portable row counts.

## Gotchas

- **`$entity->save()` writes immediately; `Orm::get()->save($entity)` does not.** The second form queues
  the entity until `Orm::get()->persist()`. Keep a reference to queued objects: storage uses weak keys.
- **Related entities.** A new related entity is saved with its owner. A related entity that already exists
  and was modified is saved only with `save(cascade: true)`.

## Verify

Run a guarded update twice and check the second call changes no row. For optimistic locking, load two
copies, save the first and verify the stale second write fails. For upserts cover new, repeated and
out-of-scope keys.

Documentation: https://gethectororm.com/docs/1.x/orm/optimistic-locking
