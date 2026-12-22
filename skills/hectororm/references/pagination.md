# Pagination for a list or API

Since 1.3, both the ORM and standalone query builder accept pagination requests from `hectororm/pagination`.
Use an entity builder for full entities, a standalone `QueryBuilder` for raw rows. Keep access scope,
filters and sort order identical on every page. Bound the page size at the application boundary.

| Caller needs | Request in `Hector\Pagination\Request` |
|---|---|
| Jump to a numbered page | `new OffsetPaginationRequest(page: 2, perPage: 25)` — one-based, increasingly costly at deep offsets |
| Move forward or backward through an indexed list | `new CursorPaginationRequest(perPage: 25)` — seek from the last position |
| A specific slice, e.g. an HTTP item range | `new RangePaginationRequest(start: 25, end: 49)` — zero-based, inclusive |

Use an explicit **total order** in every mode. A timestamp alone can tie. Add the primary key or all
remaining parts of a unique key. For cursors use plain, non-null, selected columns whose SQL order
matches comparison with a bound value. Avoid expressions, nullable keys and MySQL `ENUM` ordering.

```php
use Hector\Pagination\Request\CursorPaginationRequest;

$query = fn() => Invoice::query()
    ->where('account_id', $accountId)
    ->orderBy('issued_at', 'DESC')
    ->orderBy('invoice_id', 'DESC');

$page = $query()->paginate(new CursorPaginationRequest(perPage: 25));
$items = $page->getArrayCopy();
$next = $page->createNavigator()->getNextRequest();
if ($next !== null) {
    $nextPage = $query()->paginate($next);
}
```

- Reset the cursor on filter or sort changes and reapply authorization independently. A cursor is not
  a snapshot of rows that change sort keys. For an HTTP handler, return navigation links rather than
  fetching the next page eagerly. See `pagination-http.md` for PSR-7, encoders and response headers.
- `count($page)` counts returned items. Request `withTotal: true` and read `getTotal()` only when needed;
  expect a separate count. For a range response inspect `getContentRange()`.
- A one-to-many join can repeat parents. On the ORM builder try `paginate($request, withTotal: true,
  optimized: true)` to page distinct primary keys. Qualify the parent key (`main.invoice_id`) and check
  the total and generated SQL. Use `with()` instead when the join only supplies related data.

## Verify

Seed equal sort values across a boundary and a row outside scope. Compare concatenated IDs with the
unpaged order, including empty, short and exactly full last pages. Check backward navigation, final
`null` continuation, out-of-range requests and totals with duplicate join rows.

Documentation: https://gethectororm.com/docs/1.x/components/pagination
