---
name: hectororm
description: >
  Set up, use, test, debug or upgrade Hector ORM and its standalone PHP components (hectororm/hectororm,
  hectororm/orm, hectororm/query, hectororm/connection, hectororm/migration and related packages).
  Use for schema inspection, entities, custom types, relationships, queries, subqueries, sorting,
  collections, HTTP pagination, repositories, writes, transactions, migrations, batch jobs and database
  performance. Also use when reviewing or refactoring database code in a Hector project, including raw
  SQL, hand-mapped rows and N+1 queries, even if the request does not name Hector.
license: MIT
compatibility: PHP and Composer, Hector ORM 1.x or its standalone components.
---

# Hector ORM

Use the smallest installed Hector API that preserves the caller's result and the database guarantees.

## How to apply

1. **Identify the runtime.** Check `composer show 'hectororm/*'` or `composer.lock`, PHP, the driver and
   server version. The examples target 1.7; recommend the latest patch of the installed minor for bug
   fixes. Check earlier releases against their installed signatures; the 1.x website and the development
   branch may describe newer APIs.
2. **Use what the project installed.** `hectororm/hectororm` replaces the individual packages. With only
   standalone components, use their APIs directly. Do not introduce entities just to run a query.
3. **Read the surrounding code and schema.** Locate the connection, access constraints, and any mapped
   entity. Reuse its conversions and lifecycle. Follow local naming, error handling and return contracts.
4. **Open the relevant files below before writing code.** Combine rows for tasks that cross areas.
   Examples assume the project's namespace, autoloading, imports and scoped inputs.
5. **Verify on a test database.** Exercise the normal path and a case that must be excluded or rejected.
   Report the versions and engines tested, and any behavior still inferred from source.

## References

| Task | Read |
|---|---|
| Install or bootstrap Hector; connections, replicas, driver capabilities, cache and workers | [bootstrap](references/bootstrap.md) |
| Inspect an existing database, its columns, indexes and constraints | [schema](references/schema.md) |
| Map a table to an entity; attributes, custom mappers and lifecycle hooks | [entity](references/entity.md) and [data types](references/data-types.md) |
| Choose a conversion, handle timezones, implement a custom type or check a round trip | [data types](references/data-types.md) |
| Map or look up a composite key | [schema](references/schema.md), [entity](references/entity.md) and [queries](references/queries.md) |
| Declare a relationship; load or save related entities | [relationships](references/relationships.md) |
| Query data: finders, conditions, dynamic sorting, projections, aggregates and joins | [queries](references/queries.md) |
| Compose subqueries, `EXISTS`, derived tables, SQL expressions or unions; avoid duplicated totals | [advanced queries](references/advanced-queries.md) |
| Filter, group or transform results in PHP; choose eager or lazy collections | [collections](references/collections.md) |
| Add or change a repository or another data-access class | [repository](references/repository.md) and [queries](references/queries.md) |
| Page a result by offset, cursor or range | [pagination](references/pagination.md) |
| Build a paginated HTTP endpoint, cursor tokens, navigation links or range headers | [pagination](references/pagination.md) and [HTTP pagination](references/pagination-http.md) |
| Create, update or delete data; counters, upserts and optimistic locking | [persistence](references/persistence.md) |
| Protect dependent writes; locks, retries and savepoints | [transactions](references/transactions.md) and [persistence](references/persistence.md) |
| Import, export or backfill in bounded batches; resume a job | [batch](references/batch.md), plus [pagination](references/pagination.md) for cursors or [transactions](references/transactions.md) for writes |
| Change the database schema | [migrations](references/migrations.md), then [entity](references/entity.md) for affected mappings |
| Write isolated tests for mappings, repositories, writes or migrations | [testing](references/testing.md) and the reference for the operation |
| Optimize a slow path or diagnose SQL, hydration or persistence failures | [diagnostics](references/diagnostics.md), then [queries](references/queries.md) or [persistence](references/persistence.md) |
| Upgrade packages, replace deprecated APIs or assess compatibility | [upgrade](references/upgrade.md) and [testing](references/testing.md) |
| Review or refactor data-access code | [review](references/review.md), then the reference for each proposed change |

## Keep explicit SQL when it is the better tool

Raw SQL through `Connection` stays legitimate for statements the builder cannot express or would obscure:
window functions, recursive CTEs, engine-specific syntax, a tuned reporting query. Keep it inside the
data-access class and bind values. Choose identifiers, ordering and SQL expressions from fixed application
choices. Do not rewrite a clear, tested query only to remove SQL.

## Documentation

- Entity builder (finders, conditions, pagination, locking): https://gethectororm.com/docs/1.x/orm/builder
- Query builder (columns, joins, aggregates, fetching): https://gethectororm.com/docs/1.x/components/query
- Column types and conversions: https://gethectororm.com/docs/1.x/components/data-types
- All pages: https://gethectororm.com/llms.txt
