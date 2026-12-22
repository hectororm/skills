# Composing queries

Start with what **one output row** represents. For ordinary filters, joins and grouped totals see
`queries.md`. Use `Hector\Query\Select` for a nested statement and pass it directly to the outer
builder. Hector renders the complete query and collects its parameters at execution time.

| Need | Choose |
|---|---|
| Keep invoices with or without a matching payment | `whereExists()` or `whereNotExists()` |
| Add one computed value to each invoice | A scalar `Select` in `column()` |
| Combine several one-to-many totals without multiplying rows | Group each child table first, then join the grouped `Select` |
| Stack compatible rows from different sources | `Union` or `UNION ALL` |

## Filter without duplicating parents

An invoice with two card payments should appear once. Correlate the payment with the **current**
invoice. The ORM uses `main` for the entity table:

```php
use Hector\Query\Select;
use Hector\Query\Statement\Quoted;

$payments = (new Select())->from('payment', 'p')
    ->column('p.payment_id')
    ->where('p.invoice_id', new Quoted('main.invoice_id'))
    ->where('p.method', $method);

$invoices = Invoice::query()
    ->where('account_id', $accountId)
    ->whereExists($payments)
    ->all();
```

`Quoted` (since 1.3) marks an identifier. A plain string as the second argument of `where()` would
be a bound **value**. Match every part of a composite key. `whereNotExists($payments)` here means
no payment **of this method**. Remove the method condition to find invoices with no payments at all.

## Project a scalar subquery

For the latest payment date per invoice, `MAX` returns one value, `null` when no payment matches.
This example uses standalone `hectororm/query`; `i` is the explicit outer alias:

```php
use Hector\Query\QueryBuilder;
use Hector\Query\Select;
use Hector\Query\Statement\SqlFunction;

$latest = (new Select())->from('payment', 'p')
    ->column(new SqlFunction('MAX', 'p.received_at'))
    ->where('p.invoice_id = i.invoice_id')
    ->where('p.method', $method);

$rows = (new QueryBuilder($connection))->from('invoice', 'i')
    ->column('i.number')
    ->column($latest, 'last_payment_at')
    ->where('i.account_id', $accountId)
    ->orderBy('i.invoice_id')
    ->fetchAll();
```

For a non-aggregate scalar, select one column and guarantee at most one row, for example with a
deterministic order and `limit(1)`. To return several fields from the same group, consider a join.

## Join precomputed totals

Joining two payments and three credit notes directly gives six rows for one invoice. A final `GROUP BY`
then overcounts both sums. `SUM(DISTINCT amount_cents)` would lose legitimate equal amounts.
Instead, produce one row per invoice in **each** child query:

```php
use Hector\Query\QueryBuilder;
use Hector\Query\Select;

$payments = (new Select())->from('payment')
    ->column('invoice_id')
    ->column('SUM(amount_cents)', 'paid')
    ->groupBy('invoice_id');
$credits = (new Select())->from('credit_note')
    ->column('invoice_id')
    ->column('SUM(amount_cents)', 'credited')
    ->groupBy('invoice_id');

$rows = (new QueryBuilder($connection))->from('invoice', 'i')
    ->column('i.number')
    ->column('COALESCE(p.paid, 0)', 'paid_cents')
    ->column('COALESCE(c.credited, 0)', 'credited_cents')
    ->leftJoin($payments, 'p.invoice_id = i.invoice_id', 'p')
    ->leftJoin($credits, 'c.invoice_id = i.invoice_id', 'c')
    ->where('i.account_id', $accountId)
    ->orderBy('i.invoice_id')
    ->fetchAll();
```

This assumes globally unique invoice IDs. For account-local IDs, group and join on **both** keys.
Keep child filters inside their subqueries to retain parents with no matches. Use `having()` inside
a grouped query for an aggregate threshold, or filter on its alias in the outer query. Compare plans
with a correlated scalar for a small, selective parent set.

## Expressions and bindings

Use ordinary builder arguments for values. For a computed column, `Expression` (since 1.3) combines
SQL fragments, `Quoted` quotes an identifier for the driver and `Raw` can carry named bindings:

```php
use Hector\Query\QueryBuilder;
use Hector\Query\Statement\Expression;
use Hector\Query\Statement\Quoted;
use Hector\Query\Statement\Raw;

$withFee = new Expression(
    new Quoted('i.total_cents'),
    ' + ',
    new Raw(':fee_cents', ['fee_cents' => $feeCents]),
);
$rows = (new QueryBuilder($connection))->from('invoice', 'i')
    ->column('i.number')
    ->column($withFee, 'with_fee_cents')
    ->where('i.account_id', $accountId)
    ->where('i.status', 'open')
    ->fetchAll();
```

Only use fixed SQL fragments and allowlisted identifiers. Keep explicit placeholder names unique
across the whole statement, including subqueries. Prefer automatic bindings through `where()` for
repeated values. Do not render each branch separately and splice the SQL strings together.

## Combine result sets

For alternatives on one table, prefer `whereIn()` or grouped conditions. For a combined list of
invoice numbers with payments or credits, each branch below enforces account scope. This MySQL
example keeps one row **per event**, including equal amounts:

```php
use Hector\Connection\Bind\BindParamList;
use Hector\Query\Select;
use Hector\Query\Union;

$payments = (new Select())->from('payment', 'p')
    ->innerJoin('invoice', 'i.invoice_id = p.invoice_id', 'i')
    ->columns('i.number', 'p.amount_cents')
    ->where('i.account_id', $accountId);
$credits = (new Select())->from('credit_note', 'c')
    ->innerJoin('invoice', 'i.invoice_id = c.invoice_id', 'i')
    ->columns('i.number', 'c.amount_cents')
    ->where('i.account_id', $accountId);

$events = (new Union())->addSelect($payments, $credits)->all();
$bindings = new BindParamList();
$sql = $events->getStatement($bindings, $connection->getDriverInfo());
$rows = $connection->fetchAll($sql, $bindings);
```

`Union::all()` selects `UNION ALL`; it does not fetch rows. Omit it to deduplicate **entire projected
rows**. Match column count, order and compatible types. For a sorted feed, project a source and event
ID and order the combined result, not just individual branches. Check compound SQL syntax on the
target engine. `Connection::fetchAll()` returns an array; use it for bounded results.

## Verify

Include a parent with no children, repeated equal amounts, multiple children on both sides and an
unrelated account. Compare totals against independent sums. Inspect the final SQL and bindings as
in `diagnostics.md`; consume builder generators before measuring query count.

Documentation: https://gethectororm.com/docs/1.x/components/query
