# Reviewing data-access code

The goal of a review is to say which changes are worth making, not to rewrite everything in the ORM's
style. Code that is correct and clear stays, including SQL.

## Procedure

1. List every place that touches the database: entity and builder calls, SQL sent through `Connection` or
   PDO, and loops over collections that read relationships.
2. Compare each one with the patterns below.
3. Before recommending a change, check what it must preserve: the conditions (tenant or owner scope), the
   shape and types of the result, the ordering, the number of queries, and the transaction or concurrency
   guarantees.
4. For a review, report with the template at the end. For a requested refactor, follow the procedure below.

## Patterns worth reporting

| Pattern                                                               | Consequence                                 | Native alternative                               |
|-----------------------------------------------------------------------|---------------------------------------------|--------------------------------------------------|
| Raw SQL on an entity's table, then enum, JSON or date conversion by hand | The mapping exists twice and will drift  | Read the entity (`get()`, `all()`)               |
| Entities loaded to count, to test existence or to add up a column     | Rows are hydrated to produce one value      | `count()`, `exists()`, an aggregate projection   |
| A relationship read inside a loop                                     | One query per entity                        | `with([...])`, or one aggregate query            |
| Entities loaded to show a few columns of a long list                  | Memory and conversion cost for unused data  | A projection                                     |
| A value read, changed in PHP and saved (counter, stock, total)        | A concurrent change is lost                 | `Increment` / `Decrement` in a builder update    |
| Several dependent writes without a transaction                        | Partial data after a failure                | `Orm::get()->transaction(...)`                   |
| The same constraint repeated in every method                          | One method will forget it                   | One private builder method                       |
| `Entity::find($id)` where rows belong to a tenant or owner            | A record of another tenant can be read      | `find()` on the scoped builder                   |
| `orWhere()` chained after a scope or another condition, without a group | Rows outside the scope are returned         | A closure group: `where(function ($where) {...})` |
| A builder kept in a property or reused for two reads                  | The second read is silently narrowed        | A new builder per read                           |
| A base repository or wrapper that only forwards to the entity         | A layer to maintain that adds no behavior   | Call the entity; keep methods that add a rule    |

## What to keep

- SQL that the builder cannot express or would obscure: window functions, recursive CTEs, engine-specific
  syntax, a tuned reporting query. At most, ask for bound parameters and a comment saying why it is SQL.
- Builder writes chosen for atomicity. Do not turn them into entity loops.
- Any code whose native version would be neither simpler nor safer.

## When asked to refactor

1. Trace callers through the response or job output. Capture representative results before changing a
   query, including missing rows, another account, duplicates from joins and the ordering of ties.
2. Replace one operation at a time. For example, instead of selecting `*` by UUID and rebuilding an
   `Invoice` from a row with manual enum and JSON conversion, return the mapped entity:

   ```php
   return Invoice::query()
       ->where('account_id', $accountId)
       ->where('invoice_uuid', $uuid)
       ->get();
   ```

   This assumes a text UUID and a nullable result. Use `getOrFail()` if the contract requires an
   exception. For a public array response, preserve its fields and scalar types at the boundary;
   never substitute automatic entity serialization. For selected columns keep a projection.
3. Update affected callers, type declarations, test doubles and tests together. Remove a redundant
   mapper or wrapper only after checking remaining uses. Keep locks, state predicates, affected-row
   checks and transaction boundaries intact.
4. Compare the same fixtures, query count and failure behavior before and after. If changing a write,
   check rollback and concurrent changes. State which SQL stayed and why.

## Report template

Order findings by impact: correctness and data safety first, then query count, then simplification.

```markdown
## Worth changing

### <file>:<line> <short title>
- **Now:** what the code does.
- **Consequence:** the concrete problem (wrong result, lost update, N queries, duplicated mapping).
- **Change:** the native alternative, in one or two lines of code.
- **To preserve:** scope, result shape, ordering or guarantees the change must keep.

## Optional
(same structure, for simplifications without a functional gain)

## Keep as is
- <file>:<line> why this code is justified.
```

Say what you measured (for example the number of queries) and what you only read.
