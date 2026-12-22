# Column conversions and custom types

Read the database type reported by schema discovery, the stored value and the PHP property together.
Hector selects a conversion from `TypeSet`. A named property type can guide that conversion. Use a
class-level `#[Orm\Type(column: '...', type: ...::class)]` to override it for one column.

| Stored form | Mapping decision |
|---|---|
| Integer, including flags | Use `int` or a typed `bool` for 0/1; use `BooleanType` for a magic flag. |
| `DECIMAL`, `NUMERIC` | Keep `DecimalType` and `string` for precision. Check the actual driver value; SQLite numeric affinity can already have rounded it. |
| `DATE`, `DATETIME`, `TIMESTAMP` | Use a typed date property. For an immutable magic value configure `DateTimeType` with `class: DateTimeImmutable::class` and the stored format. |
| Recognized `JSON` | `JsonType` decodes objects as associative arrays by default. `associative: false` yields objects. Match the property's shape to possible JSON scalars too. |
| JSON stored in `TEXT` or `VARCHAR` | Declare `JsonType` explicitly to encode and decode the column. |
| Backed enum | `EnumType` with `enum: InvoiceStatus::class`. Use `try: true` only if an unknown value should become `null` and the property allows it. |
| UUID | Choose the PHP representation first: `RamseyUuidType` for UUID objects, `UuidType` for strings. Both support the same storage formats. |

Type classes live under `Hector\DataTypes\Type`. Magic entities have no declared property type to guide
the conversion. A projection or builder assignment bypasses the entity mapping: use stored values.

## Dates and timezones (since 1.7)

Start with what existing rows mean. For an instant, distinguish the **storage timezone** from the
**object timezone**. For example, with UTC storage and Paris business hours:

```php
use DateTimeImmutable;
use DateTimeZone;
use Hector\Connection\Connection;
use Hector\DataTypes\Type\DateTimeType;
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\MagicEntity;

$connection = new Connection($dsn, $username, $password, timezone: new DateTimeZone('UTC'));

/** @property DateTimeImmutable $starts_at */
#[Orm\Type(
    column: 'starts_at',
    type: DateTimeType::class,
    class: DateTimeImmutable::class,
    timezone: new DateTimeZone('Europe/Paris'),
)]
class Appointment extends MagicEntity {}
```

- Bootstrap the ORM with that connection. A July appointment at `11:00` in Paris is stored at
  `09:00` UTC and hydrated at `11:00` in Paris. Test a winter date too.
- `Connection` converts bound `DateTimeInterface` values and sets the session timezone on MySQL,
  MariaDB and PostgreSQL. SQLite has no session timezone. Strings are bound as supplied.
- With no connection timezone, the SQL session is unchanged, bindings use PHP's default zone and
  `DateTimeType` uses its object zone for storage (PHP's default unless configured).
- A SQL `DATE` represents a calendar day. The ORM skips the connection timezone conversion for it.
  For a date-only predicate on a text column, bind the intended day's `Y-m-d` string.
- For fractional seconds, match column precision, `DateTimeType`'s `format:` and the connection's
  `dateTimeFormat:` for bound values. The default binding format only includes whole seconds.

## UUIDs

For a new mapping, prefer `RamseyUuidType` when `ramsey/uuid` is available at runtime
(`composer show ramsey/uuid`) and the project has no string convention. Use `Ramsey\Uuid\UuidInterface`
for the property or `@property` annotation. Assign a UUID object, not a string. Keep `UuidType` and
`string` for existing string contracts or when the library is absent.

Both types default to 36-character text. Use `storage: 'binary'` for 16 bytes or
`storage: 'hexadecimal'` for 32 hex characters. For example, on a magic entity with a binary UUID:

```php
use Hector\DataTypes\Type\RamseyUuidType;
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\MagicEntity;
use Ramsey\Uuid\UuidInterface;

/** @property UuidInterface $credit_uuid */
#[Orm\Type(column: 'credit_uuid', type: RamseyUuidType::class, storage: 'binary')]
class CreditNote extends MagicEntity {}
```

A builder condition on a binary column needs the 16 bytes bound as a LOB. A plain string is bound as
text, which SQLite never matches against a stored BLOB. With `$uuid` a `UuidInterface`:

```php
use Hector\Connection\Bind\BindParam;

$note = CreditNote::query()
    ->where('credit_uuid', new BindParam('credit_uuid', $uuid->getBytes(), \PDO::PARAM_LOB))
    ->get();
```

## When a built-in type cannot represent a domain value

Suppose `Reference` validates an invoice number in its constructor and exposes the exact string in
its public `$value` property. Map both directions once. The example uses `AbstractType::assertNullable()`
(since 1.4):

```php
use Hector\DataTypes\Exception\ValueException;
use Hector\DataTypes\ExpectedType;
use Hector\DataTypes\Type\AbstractType;

final class ReferenceType extends AbstractType
{
    public function fromSchema(mixed $value, ?ExpectedType $expected = null): ?Reference
    {
        if ($value === null) {
            $this->assertNullable($expected);
            return null;
        }
        if (!is_string($value)) {
            throw ValueException::castError($this);
        }
        return new Reference($value);
    }

    public function toSchema(mixed $value, ?ExpectedType $expected = null): ?string
    {
        if ($value === null) {
            $this->assertNullable($expected);
            return null;
        }
        if (!$value instanceof Reference) {
            throw ValueException::castError($this);
        }
        return $value->value;
    }
}
```

On the entity, use `#[Orm\Type(column: 'reference', type: ReferenceType::class)]` and
`public ?Reference $reference = null;`. Additional named attribute arguments go to the constructor.
Use `$orm->getTypes()->add('domain_sql_type', new ReferenceType())` only for a distinct database type
whose **every** column has this meaning. Register it before mapping any entity.

`equals()` compares the collected storage value with the original database value. The inherited
comparison works for exact strings. Override it only if the database returns equivalent representations
that differ; keep `null`, zero and empty strings distinct.

## Verify

Test `toSchema(fromSchema($raw))`, invalid input, `null` and precision boundaries. Then load a row,
check `isAltered('reference')` is false, change it, save, inspect raw SQL and reload. Test both a changed
value and a second unchanged save. For dates include a non-UTC offset and the actual fractional precision.

Documentation: https://gethectororm.com/docs/1.x/components/data-types
