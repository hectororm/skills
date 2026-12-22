# Mapping a table to an entity

## Before writing

1. Read the table definition: column names, types, nullability, defaults, primary key, generated columns.
2. Follow the project's entity style. **Default to `MagicEntity`** when there is no convention. Hector
   uses the database schema for column access, so new columns do not require new PHP properties.
   Choose `Entity` when the project needs native typed properties.
3. Choose conversions from `data-types.md`. The examples below assume text UUIDs and JSON stored in `TEXT`.

## Magic entity

```php
use DateTimeImmutable;
use Hector\DataTypes\Type\DateTimeType;
use Hector\DataTypes\Type\EnumType;
use Hector\DataTypes\Type\JsonType;
use Hector\DataTypes\Type\UuidType;
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Collection\Collection;
use Hector\Orm\Entity\MagicEntity;

/**
 * @property int|null $invoice_id
 * @property int $account_id
 * @property string $invoice_uuid
 * @property string $number
 * @property InvoiceStatus $status
 * @property int $total_cents
 * @property array|null $metadata
 * @property DateTimeImmutable $issued_at
 * @property-read Collection<Payment> $payments
 */
#[Orm\Type(column: 'invoice_uuid', type: UuidType::class)]
#[Orm\Type(column: 'status', type: EnumType::class, enum: InvoiceStatus::class)]
#[Orm\Type(column: 'metadata', type: JsonType::class)]
#[Orm\Type(column: 'issued_at', type: DateTimeType::class, class: DateTimeImmutable::class)]
#[Orm\HasMany(target: Payment::class, name: 'payments', columns: ['invoice_id' => 'invoice_id'])]
class Invoice extends MagicEntity {}
```

PHPDoc tells tools what `$invoice->status` and `$invoice->payments` return. The attributes configure
the conversions and relationship at runtime. Do not declare public properties that shadow magic access.

## Classic entity

```php
use DateTimeImmutable;
use Hector\DataTypes\Type\EnumType;
use Hector\DataTypes\Type\JsonType;
use Hector\DataTypes\Type\UuidType;
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\Entity;

#[Orm\Type(column: 'invoice_uuid', type: UuidType::class)]
#[Orm\Type(column: 'status', type: EnumType::class, enum: InvoiceStatus::class)]
#[Orm\Type(column: 'metadata', type: JsonType::class)]
class Invoice extends Entity
{
    public ?int $invoice_id = null;
    public int $account_id;
    public string $invoice_uuid;
    public string $number;
    public InvoiceStatus $status;
    public int $total_cents;
    public ?array $metadata = null;
    public DateTimeImmutable $issued_at;
}
```

- Match public property names to column names. Use a projection when the caller needs only a few fields.
- Make the property nullable when the column is. An auto-increment key is `?int` with a `null` default; it
  is set after the first `save()`.
- For a `NOT NULL` column with a database default, a nullable property left at `null` lets the database
  apply its default on insert; the entity is refreshed after the save.
- A property that matches no column is ignored by the ORM.

## Attributes for both styles

- By convention `InvoiceLine` maps to `invoice_line`. Use `#[Orm\Table('name')]` for a different name.
- Use the table's primary key, including all columns of a composite key. For a view without a
  declared key, `#[Orm\Primary('invoice_id', 'line_no')]` identifies each line if that pair is
  unique and non-null. The attribute does not create a constraint or make a view writable.
- `#[Orm\Version('version')]` (since 1.7) turns on optimistic locking on an integer column.
- Use `#[Orm\Hidden('col')]` to omit a magic entity's column from JSON and debug output.
- Document generated columns (since 1.5) with `@property-read` on magic entities. On classic entities
  use a nullable property. The database supplies the value; Hector refreshes it after a save.

## When to customize the mapper

Use a type for one column and a projection for a read-only result. Consider a mapper when several
columns together represent one writable domain value, such as an amount and its currency.
Select it with `#[Orm\Mapper(InvoiceMapper::class)]`. Start from `Hector\Orm\Mapper\MagicMapper`
for `MagicEntity` or `GenericMapper` for `Entity`. Hector creates one mapper per entity class;
keep per-record state on the entity.

Pair `hydrateEntity()` with `collectEntity()`. Preserve the requested subset **and order** of
columns during collection. Test unchanged reads, edits to each part and a save followed by reload.

## Lifecycle hooks

Register a PSR-14 listener with the dispatcher supplied to the ORM. For example, in a listener for
`Hector\Orm\Event\EntityBeforeSaveEvent`, restrict the change to new invoices:

```php
$invoice = $event->getEntity();
if ($invoice instanceof Invoice && !$event->isUpdate()) {
    $invoice->issued_at ??= new \DateTimeImmutable();
}
```

Before-save and before-delete events can cancel a write with `stopPropagation()`. An after-save event
can run **before the outer transaction commits**. Use `afterCommit()` for post-commit work. Builder
writes bypass these listeners. See https://gethectororm.com/docs/1.x/orm/events

## Verify

- Load an existing row and check that `isAltered()` returns `false` before making any changes.
- Create an entity, save it, load it again with `find()` and compare every property.
- Read the row with plain SQL and check the stored form of each converted column.
