# Querying data

Examples use an `Invoice` entity that has many `Payment` entities through a `payments` relationship.

## Choose each read by what the caller needs

| The caller needs                               | Use                                                    | Returns               |
|------------------------------------------------|--------------------------------------------------------|-----------------------|
| One record by primary key, no other constraint | `Invoice::find($id)`                                   | `?Invoice`            |
| One record by other criteria                   | `...->get()`                                           | `?Invoice`            |
| One record that must exist                     | `findOrFail($id)` / `...->getOrFail()`                 | `Invoice`, or throws `NotFoundException` |
| Several records                                | `...->all()`                                           | `Collection<Invoice>` |
| Records together with related records          | `...->with(['payments'])->all()`                       | `Collection<Invoice>` |
| A yes/no answer                                | `...->exists()`                                        | `bool`                |
| A number of records                            | `...->count()`                                         | `int`                 |
| A few columns for a list, widget or export     | `...->resetColumns()->columns(...)->fetchAll()`        | rows of raw values    |
| The values of one column                       | `...->resetColumns()->column('number')->fetchColumn()` | raw values            |
| A sum, an average or figures per group         | `...->resetColumns()->column('SUM(...)', 'total')`     | rows of raw values    |

`...` is a builder: `Invoice::query()` followed by conditions. Return an entity when the caller works with a
complete business record: it is typed, converted and can be saved. Do not load entities to answer a yes/no
question, to count, to add up a column, or to show two columns of a long list.

## Composite keys

For `invoice_line` with primary key `(invoice_id, line_no)`, pass one positional array per key,
in index order. Here `$invoiceId` belongs to an invoice already authorized for the account.

```php
$line = InvoiceLine::find([$invoiceId, 1]);
$lines = InvoiceLine::findAll([$invoiceId, 1], [$invoiceId, 2]);
```

`find()` returns one entity or `null` for one key. `findAll()` returns the matching entities,
not placeholders for missing keys. Add any further scope or ordering on `InvoiceLine::query()`
before the finder. Two independent `whereIn()` lists would also match unintended pairs.

## Conditions

- A backed enum case is a valid condition value: `->where('status', InvoiceStatus::Open)`. Since 1.7, so is
  a `DateTimeInterface`.
- To filter on a related entity, name the relationship: `->where('payments.method', PaymentMethod::Card)`.
  The builder adds the `LEFT JOIN` and a `DISTINCT` itself. Paths can be chained (`'address.city.name'`).
- `whereEquals(['status' => 'open', 'account_id' => [1, 2]])` uses `=` for scalars and `IN` for arrays.

### Grouping conditions in parentheses

`where()` and `orWhere()` accept a closure. Its first argument is a `Conditions` object: every condition
added to it goes inside one pair of parentheses. Inside the closure, `$this` is the builder.

```php
use Hector\Query\Statement\Conditions;

$invoices = Invoice::query()
    ->where('account_id', $accountId)
    ->where(function (Conditions $where): void {
        $where->where('status', InvoiceStatus::Open);
        $where->orWhere('status', InvoiceStatus::Draft);
    })
    ->all();
// WHERE account_id = ? AND ( status = ? OR status = ? )
```

Groups can be nested, and relationship paths work inside them. A group that receives no condition is left
out of the query, which suits optional filters.

- **An `orWhere()` outside a group is not parenthesised.** Chaining `where('account_id', $id)`,
  `where('status', 'open')` and `orWhere('status', 'draft')` produces
  `account_id = ? AND status = ? OR status = ?`, which returns the drafts of every account. Put the
  alternatives in a group whenever the builder carries another condition.
- **The closure runs each time the SQL is built** (once for `count()`, again for `all()`), not when
  `where()` is called. Keep it free of side effects.

## Dynamic sorting (since 1.3)

Use `orderBy()` for fixed ordering or `new Sort('issued_at', 'DESC')` for a reusable sort in
`Hector\Query\Sort`. For request parameters, expose aliases through `SortConfig`:

```php
use Hector\Query\Sort\SortConfig;

$sorts = new SortConfig(
    allowed: ['date' => 'issued_at', 'amount' => 'total_cents'],
    default: ['date:desc'],
);
$builder = Invoice::query()
    ->where('account_id', $accountId)
    ->applySort($sorts->resolve($queryParams))
    ->orderBy('invoice_id', 'DESC');
```

`?sort=amount:asc` sorts by `total_cents`. Unknown aliases are ignored; if none match, the default
applies. Append the unique tie-breaker **after** all requested sorts. Test tied values and an unknown
alias. Never pass a request field directly to `orderBy()`.

## Projections and aggregates

The entity builder selects every column of the entity. Call `resetColumns()` before choosing your own:

```php
$totalsByStatus = Invoice::query()
    ->where('account_id', $accountId)
    ->resetColumns()
    ->column('status')
    ->column('SUM(total_cents)', 'total')
    ->groupBy('status')
    ->fetchAll();
```

Filter rows with `where()` before grouping. To filter groups, add e.g.
`->having('SUM(total_cents)', '>', $minimumCents)` before `fetchAll()`. Keep the expression fixed
and pass the threshold as a value.

## Joins

Prefer a relationship condition when the join only filters. Write the join when you select or aggregate
columns of the other table. In an entity builder, the entity's table has the alias `main`:

```php
$paidByInvoice = Invoice::query()
    ->resetColumns()
    ->column('main.number')
    ->column('SUM(p.amount_cents)', 'paid')
    ->innerJoin('payment', 'p.invoice_id = main.invoice_id', 'p')
    ->where('main.account_id', $accountId)
    ->groupBy('main.invoice_id')
    ->fetchAll();
```

If you only need to test for a matching payment, consider `whereExists()`. If you need totals from
multiple one-to-many relationships, aggregate each before joining. See `advanced-queries.md` for
subqueries, expressions, unions and parameter binding.

## Related records

Reading a relationship inside a loop runs one query per entity. Load it for the whole collection instead:

```php
$invoices = Invoice::query()->where('account_id', $accountId)->with(['payments'])->all();
```

For a nonempty result and this simple `HasMany`, expect two queries. Nested relationships:
`with(['payments' => ['refunds']])`.
If only a figure about the related rows is needed (a count, a sum), use one aggregate query instead of
loading them.

## Tables without an entity

Use `hectororm/query` directly when a table has no entity or the ORM is not installed:

```php
use Hector\Query\QueryBuilder;

$rows = (new QueryBuilder($connection))
    ->from('invoice')
    ->columns('number', 'total_cents')
    ->where('account_id', $accountId)
    ->orderBy('number')
    ->fetchAll();
```

The result contains raw values. Consume it before checking logs or leaving a transaction.

## Large result sets

For a client-facing page see `pagination.md`. For a scan, export or backfill see `batch.md`.

## Gotchas

- **A builder is mutable.** Conditions, ordering and limits accumulate on the instance, and `get()` sets
  `LIMIT 1`. Reusing one builder for two reads silently narrows the second one. Start each read from a new
  builder; never store a builder in a property.
- **Match conditions to the stored representation.** For mapped values, check the column type and
  the parameters bound by the installed builder (see `data-types.md`).
- **A projection bypasses type conversion.** `fetchOne()`, `fetchAll()` and `fetchColumn()` return what the
  database driver returns: an enum column is its backing value, a JSON column is a string, a date is a
  string. If the caller needs converted values, return entities instead of converting by hand.
- **Builder `fetchAll()` and `fetchColumn()` return a `Generator`.** Iterate once; use
  `iterator_to_array($rows, false)` for a bounded list. `Connection::fetchAll()` returns an array.
  The result stays active on the connection while you iterate; see `batch.md` before querying in the loop.
- **`find()` with several keys is deprecated.** Use `findAll($id1, $id2)`, which always returns a
  `Collection`.
- **A `Collection` is an object.** Test it with `isEmpty()` or `count()`; `empty($collection)` is always
  false.
