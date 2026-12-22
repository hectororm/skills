# Measuring and debugging database code

Start with one reproducible input, the expected result and the installed package, PHP and database
versions. Identify the actual connection and schema. Reproduce in a test database with the same indexes
and data distribution where possible.

## Capture the executed queries

Configure the connection **used by the code** with `logger: new \Hector\Connection\Log\Logger()` at
bootstrap. Use the same fixture for both runs. Exclude initialization, consume lazy results and include
the template, serializer or loop that accesses relations.

```php
use Hector\Connection\Log\LogEntry;

$logger = $connection->getLogger();
$start = count($logger);
$counts = [];
foreach (Invoice::query()->where('account_id', $accountId)->all() as $invoice) {
    $counts[$invoice->invoice_id] = count($invoice->payments);
}

$queries = [];
foreach (array_slice($logger->getLogs(), $start) as $entry) {
    if ($entry->getType() !== LogEntry::TYPE_QUERY) {
        continue;
    }
    $seconds = $entry->getDuration();
    $queries[] = [
        'sql' => $entry->getStatement(),
        'ms' => $seconds === null ? null : $seconds * 1000,
    ];
}
```

`count($queries)` excludes connection events. `getDuration()` returns seconds, or `null` until the
entry ends. It covers PDO preparation, binding and execution. Use `hrtime(true)` around the whole
operation only when measuring end-to-end time, including fetching, hydration and application work.

Inspect statement shapes, parameter types via `getParameters()`, order and repeated calls. Redact values
and traces before sharing. The logger retains entries; disable it for long jobs and peak-memory measurements.

## Optimize against a baseline

1. Record query count, returned rows and columns, entities hydrated, wall time and peak memory. Run with
   one parent and then many. Compare like-for-like runs, including cold versus warm metadata caches.
2. In the example above, four invoices give five reads. Adding `->with(['payments'])` before `all()`
   reduced that to two in the billing fixture. If only counts are needed, try a grouped projection:
   use a left join and count the **child key** so parents without payments still return zero.
3. If one statement dominates, inspect its plan on the target engine with representative parameters.
   Check rows scanned, sorts, join multiplicity and indexes matching the scope and ordering. Use a
   migration for a justified index. For hydration or memory cost, narrow the projection or page the scan.
4. Repeat on the same data. Compare IDs, values, types, ordering and access scope as well as time and
   volume. A smaller query count can still transfer more rows. Report before/after numbers and tradeoffs.

## Isolate a failure

For a SELECT preview, before executing the builder:

```php
use Hector\Connection\Bind\BindParamList;

$bindings = new BindParamList();
$sql = $builder->getStatement($bindings, $connection->getDriverInfo());
$types = [];
foreach ($bindings as $binding) {
    $types[$binding->getName()] = [
        'php' => get_debug_type($binding->getValue()),
        'pdo' => $binding->getDataType(),
    ];
}
```

This preview does not show the final locking clause, writes or extra eager-load queries. Compare it with
the execution log. Use fresh builders when comparing variants.

| Symptom | First comparison |
|---|---|
| Wrong rows or missing scope | Check grouping of `OR`, deferred closures, FK direction, joins, empty filters and accumulated limits. |
| SQL or binding error | Compare emitted SQL and placeholders with the driver's syntax, parameter count and stored forms. Inspect the previous exception as well as the wrapper. |
| Unknown table or column | Compare live DDL with `$orm->getSchemaContainer()->getTable('invoice')->getColumnsName()`. Check aliases, cache and worker lifetime. |
| Raw row correct, entity wrong | Compare the raw value, selected type, PHP property, nullability and `fromSchema()` output. Check `isAltered()` before editing. |
| Save missing or unexpected | Check `toSchema()`, dirty columns, queued vs immediate writes, stopped events, affected rows, version, commit and read replica lag. |

Reduce the failure to the smallest schema, fixture and operation that still fails. Add a regression
assertion on the observed contract, demonstrate it fails before the fix and passes afterwards, and
include a nearby valid case. Record sanitized SQL and binding types when reporting an upstream issue.

Documentation: https://gethectororm.com/docs/1.x/components/query
