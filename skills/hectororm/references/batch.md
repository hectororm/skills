# Imports, exports and resumable jobs

First try one scoped `update()` or `delete()` if every row gets the same operation and no entity hooks
are required. Otherwise choose how to bound the work:

| Workload | Read strategy |
|---|---|
| Process entities one at a time or stop early | `Invoice::query()->yield()` hydrates entities on demand. |
| Raw export, one pass | `Connection::yieldAll($sql, $bindings)` fetches rows individually. Check PDO buffering. |
| Stable, modest set needing multiple SQL reads | Ordered `chunk($size, $callback, lazy: false)` uses limit/offset. Do not remove rows from the filtered set between pages. |
| Large ordered scan | `chunkPaginate()` with a cursor and immutable unique order (since 1.3). |
| Restartable writes | Explicit keyset batches with a persisted checkpoint and high-water mark. |

A streamed result (`yield()`, the default lazy `chunk()`, builder `fetchAll()` and `fetchColumn()`,
`yieldAll()`) stays active on its connection until it is exhausted or released. With unbuffered MySQL
queries, any other query on that connection fails meanwhile, including a lazy relationship or `load()`.
On SQLite, rows written through the connection during the loop can be returned by it. If the loop reads
or writes on the same connection, use `chunk(..., lazy: false)` or `chunkPaginate()`, or collect the
keys first.

Size batches for the number of related rows as well as the number of parents. Do not retain processed
entities, full query logs or output arrays across batches.

## Scan with related data

```php
use Hector\Orm\Collection\Collection;
use Hector\Pagination\Request\CursorPaginationRequest;

Invoice::query()
    ->where('account_id', $accountId)
    ->orderBy('invoice_id')
    ->chunkPaginate(
        new CursorPaginationRequest(perPage: 200),
        function (Collection $items) use ($writeRow): void {
            $items->load(['payments']);
            foreach ($items as $invoice) {
                $writeRow($invoice);
            }
        },
    );
```

`chunkPaginate()` can stop when the callback returns `false`. Load relations per page only when the
consumer needs them. For a few export fields select raw columns instead; the standalone builder's
callback receives rows, not ORM entities.

## Restart after a failure

For increasing positive IDs, save the scoped maximum ID once at job creation. Start at zero or the last
committed ID. Here `$apply` and `$checkpoint` write through the **same connection**, and the checkpoint
identifies this job and account. Use one worker per checkpoint.

```php
while (true) {
    $batch = Invoice::query()
        ->where('account_id', $accountId)
        ->where('invoice_id', '>', $lastId)
        ->where('invoice_id', '<=', $upperId)
        ->orderBy('invoice_id')
        ->limit(200)
        ->all();
    if ($batch->isEmpty()) {
        break;
    }

    $lastId = $connection->transaction(function () use ($batch, $apply, $checkpoint): int {
        foreach ($batch as $invoice) {
            $apply($invoice);
            $id = $invoice->invoice_id;
        }
        $checkpoint($id);
        return $id;
    });
}
```

The read precedes this transaction. Use guarded updates or a version check if rows can change between
read and write. On failure discard the batch and reread from the committed checkpoint. A high-water
mark bounds new IDs, not late commits or changes to eligibility. Use a snapshot or a work table if
membership must be frozen. External output needs its own idempotency key or durable outbox.

For imports, read bounded input blocks, normalize stored values and `upsert()` on a real unique key
when supported. Size blocks for the engine's parameter and packet limits. Do not load an entire file
into an array before splitting it.

## Verify

Measure peak memory with increasing row counts at fixed batch size. Include a short final batch, gaps
in IDs, a changing filter and another account. Interrupt a write before the checkpoint commits, restart,
and compare final IDs and effects with an uninterrupted run.

Documentation: https://gethectororm.com/docs/1.x/orm/builder
