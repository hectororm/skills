# Working with collections

If the rows have not been fetched yet, filter, order and aggregate in SQL (`queries.md`). Use a
collection when the caller already needs the records or the transformation depends on PHP logic.

| Need | Choose |
|---|---|
| Reuse entities, load relations or edit individual records | `->all()` on an invoice builder returns `Hector\Orm\Collection\Collection<Invoice>`. |
| Visit entities once, possibly stopping early | `->yield()` returns `Hector\Orm\Collection\LazyCollection<Invoice>`. See `batch.md` before querying inside the loop. |
| Transform rows, scalars or other non-entity values | `Hector\Collection\Collection` or `Hector\Collection\LazyCollection` from `hectororm/collection`. |
| Return a list to an array-based API | `->values()->all()` on a bounded collection. Keep the keys instead for a dictionary. |

## Reuse a loaded result

Suppose `$invoices` is an ordered ORM collection already used on the account page. Keep the ORM
collection for operations on entities. Switch to a generic collection for groups and scalar results:

```php
use Hector\Collection\Collection;

$open = $invoices->filter(fn(Invoice $invoice) => $invoice->status === InvoiceStatus::Open);
$numbers = (new Collection($open))
    ->map(fn(Invoice $invoice) => $invoice->number)
    ->values()
    ->all();

$byStatus = (new Collection($invoices))
    ->groupBy(fn(Invoice $invoice) => $invoice->status->value);
```

- `filter()` and `map()` preserve keys. `values()` reindexes gaps so a JSON list stays a list.
  Group by a string or integer such as the enum's backing value. Each group is a collection.
- `first()` returns `null` for an empty collection. Use `isEmpty()` for an emptiness test.
- Filtering creates another collection, but both hold the same entity objects. Use `$open->load(['payments'])`
  before iterating if those payments are needed. Collection `save()` and `delete()` operate per entity;
  for one set-based statement see `persistence.md`.

## Consume a stream

For an iterable of raw rows, defer PHP work until the consumer asks for a value:

```php
use Hector\Collection\LazyCollection;

$numbers = (new LazyCollection($rows))->map(fn(array $row) => $row['number']);
foreach ($numbers as $number) {
    $writeNumber($number);
}
```

Treat a generator as single-pass. Use `collect()` once for a bounded result that needs a second pass.
Sorting or grouping the whole input requires retaining items. For large database reads, choose a
batch size and restart strategy in `batch.md`.

Verify empty input, gaps after filtering, repeated group keys and the number of SQL queries in the loop.

Documentation: https://gethectororm.com/docs/1.x/components/collection
