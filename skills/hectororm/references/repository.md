# Repositories and data-access classes

A repository is worth writing when it adds something on top of the entity: a constraint every read must
carry, a named business query, or a narrower return type. Write only that part. How to express each read is
covered by `queries.md`.

## Share a constraint through a private builder method

When several methods must enforce the same constraint, build it in one place and start every operation from
a fresh builder:

```php
use Hector\Orm\Collection\Collection;
use Hector\Orm\Query\Builder;

final class InvoiceRepository
{
    public function findByUuid(int $accountId, string $uuid): ?Invoice
    {
        return $this->query($accountId)->where('invoice_uuid', $uuid)->get();
    }

    /** @return Collection<Invoice> */
    public function findByStatus(int $accountId, InvoiceStatus $status): Collection
    {
        return $this->query($accountId)
            ->where('status', $status)
            ->orderBy('issued_at', 'DESC')
            ->orderBy('invoice_id', 'DESC')
            ->all();
    }

    public function hasOpenInvoices(int $accountId): bool
    {
        return $this->query($accountId)->where('status', InvoiceStatus::Open)->exists();
    }

    /**
     * @return list<array{number: string, total_cents: int}>
     */
    public function openInvoiceTotals(int $accountId): array
    {
        $rows = $this->query($accountId)
            ->where('status', InvoiceStatus::Open)
            ->resetColumns()
            ->columns('number', 'total_cents')
            ->orderBy('number')
            ->fetchAll();

        return iterator_to_array($rows, false);
    }

    /**
     * @return Builder<Invoice>
     */
    private function query(int $accountId): Builder
    {
        return Invoice::query()->where('account_id', $accountId);
    }
}
```

- `Builder<Invoice>` is what makes `get()` and `all()` typed for static analysis and IDEs.
- Use `all()` for a collection of complete invoices. No matches means an empty `Collection<Invoice>`,
  not `null`. Use `exists()` for a yes/no question and a projection for selected columns.
- Call the private method again for each operation: a builder keeps the conditions of the previous read.
- `Invoice::find($id)` ignores the constraint. When rows are scoped, look up by primary key through the
  scoped builder: `$this->query($accountId)->find($id)`.
- An `orWhere()` chained after the constraint escapes it (`scope AND a OR b`). Put alternatives in a closure
  group: `->where(function (Conditions $where): void { ... })`.
- Document the shape of a projection (`list<array{...}>`): its values are raw, not converted.

## What not to add

- A generic base repository, or a `query()` method that only returns `Invoice::query()`. Callers can use
  the entity directly; add the method when it carries a constraint.
- A method per column or per trivial primary-key lookup. `Invoice::find($id)` already exists.
- A DTO for every projection. A documented array shape is enough until the rows cross a module boundary.

If the project already has such a base class, follow it for consistency in new code and report it as a
possible simplification instead of removing it unasked.

## Verify

Call each new method with data outside the constraint (another account, another status) and check that it
is excluded.
