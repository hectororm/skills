# Relationships

## Choose the attribute by where the foreign key is

| Situation                                              | Attribute on this entity      | Mapping                                        |
|--------------------------------------------------------|-------------------------------|------------------------------------------------|
| This table holds the foreign key (many-to-one)         | `HasOne`                      | `columns: ['fk_here' => 'key_there']`          |
| The other table holds the foreign key, several rows    | `HasMany`                     | `columns: ['key_here' => 'fk_there']`          |
| The other table holds a unique foreign key, one row    | `HasOneChild` (since 1.5)     | `columns: ['key_here' => 'fk_there']`          |
| A pivot table links both                               | `BelongsToMany`               | `pivotTable`, `columnsFrom`, `columnsTo`       |
| The reverse of a relationship declared on the target   | `InverseOf` (since 1.5)       | `foreignName: 'name on the target'`            |
| Several entity types share a child or pivot (since 1.7) | `MorphTo`, `MorphOne`, `MorphMany`, `MorphToMany` | explicit columns and discriminator |

`columns` reads `[column of this entity => column of the target]`. Use the foreign key definition
to map each pair, including every part of a composite key.

```php
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\Entity;

#[Orm\HasMany(target: Payment::class, name: 'payments', columns: ['invoice_id' => 'invoice_id'])]
class Invoice extends Entity { /* ... */ }

#[Orm\HasOne(target: Invoice::class, name: 'invoice', columns: ['invoice_id' => 'invoice_id'])]
class Payment extends Entity { /* ... */ }
```

Alternatively derive `Payment`'s reverse relation with
`#[Orm\InverseOf(target: Invoice::class, name: 'invoice', foreignName: 'payments')]`. Declare the
mapping on one side and invert it on the other; two inverses cannot define each other.

For a tax row referencing `invoice_line(invoice_id, line_no)`, map both columns together:

```php
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\MagicEntity;

#[Orm\HasOne(
    target: InvoiceLine::class,
    name: 'line',
    columns: ['invoice_id' => 'invoice_id', 'invoice_line_no' => 'line_no'],
)]
class LineTax extends MagicEntity {}
```

Test two invoices that both have line 1. Each tax must resolve to its own invoice's line.

For polymorphism, repeat `MorphTo` on the child under the same name, one target per discriminator:

```php
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\MagicEntity;

#[Orm\MorphTo(target: Invoice::class, name: 'owner', columns: ['owner_id' => 'invoice_id'], discriminator: ['kind' => 'invoice'])]
#[Orm\MorphTo(target: Payment::class, name: 'owner', columns: ['owner_id' => 'payment_id'], discriminator: ['kind' => 'payment'])]
class Comment extends MagicEntity {}
```

Mirror the discriminator and reverse the columns on `MorphMany` or `MorphOne`. On a shared pivot use
`MorphToMany`, including the discriminator in the unique key. Test two types with the same numeric ID.

For a pivot table, `columnsFrom` maps this entity to the pivot and `columnsTo` maps the pivot to the target:

```php
use Hector\Orm\Attributes as Orm;
use Hector\Orm\Entity\Entity;

#[Orm\BelongsToMany(
    target: Tag::class,
    name: 'tags',
    pivotTable: 'invoice_tag',
    columnsFrom: ['invoice_id' => 'inv_id'],
    columnsTo: ['t_id' => 'tag_id'],
)]
class Invoice extends Entity { /* ... */ }
```

`where`, `orderBy` and `limit` on an attribute define what the relationship shows. They are not default
values for new entities, and a `limit` is not applied per parent when the relationship is loaded for a
whole collection.

## Reading

- A magic entity exposes the relationship as a property (`$invoice->payments`). A classic entity reads it
  with `$this->getRelated()->get('payments')`; wrap that in a typed method.
- The first access runs a query. In a loop, that is one query per entity: load the relationship for the
  whole set with `->with(['payments'])` on the builder, or `->load(['payments'])` on an entity or a
  collection that is already fetched.
- For a filtered subset of a persisted owner, query through the relationship. This reads the database
  and leaves the loaded relationship untouched.

```php
$cardPayments = $invoice->getRelated()->getBuilder('payments')
    ->where('method', PaymentMethod::Card)
    ->all();
```

## Writing

A classic entity assigns with `$entity->getRelated()->set('name', $value)`; a magic entity assigns the
property. What the owner's `save()` then does:

| Change                                          | Effect of `save()`                                              |
|-------------------------------------------------|-----------------------------------------------------------------|
| A new related entity assigned or appended       | Saved with the owner; its foreign key is filled                 |
| An existing related entity modified             | Nothing. Use `save(cascade: true)`                              |
| An entity removed from a `HasMany` collection   | **Its row is deleted**, unless the relationship sets a policy   |
| An entity removed from a `BelongsToMany` collection | The pivot row is deleted, the target entity is kept         |
| `getRelated()->unset('name')`                   | Drops the cached value and pending assignment without deleting rows |

Set the removal policy explicitly on `HasMany` and `HasOneChild` (since 1.5). `orphanRemoval: true`
deletes a removed child; `orphanRemoval: false` clears its FK, which must then be nullable. The default
on `HasOneChild` is detachment, unlike the historical deletion on removal from a `HasMany` collection.
Choose deletion only when the child belongs exclusively to this parent. Parent deletion is a separate
decision governed by SQL FK actions or explicit deletes.

## Pivot data

On a tag loaded through `tags`, use the exact names of additional pivot columns. Let Hector supply keys:

```php
$tag = $invoice->getRelated()->get('tags')[0];
$tag->getPivot()->setData(['added_at' => '2026-01-01 00:00:00'], replace: false);
$invoice->save(cascade: true);
```

Use `getKeys()` for the link keys and `getData()` for additional pivot values. `getPivot()` can be
`null` on a tag fetched directly rather than through the relationship.

## Gotchas

- **`save(cascade: true)` also saves loaded related entities.** Avoid saving unrelated pending changes.
  For a specific edit, save the child directly inside the same transaction.
- **Replacing a collection that was never loaded does not clear the database.** Only members that were
  loaded, or removed explicitly, are candidates for removal.

## Verify

Compare lazy and eager results across two parents, including an empty collection. Count queries as in
`diagnostics.md`. After a write, inspect child and pivot rows directly, including an unrelated link.

All attributes and options: https://gethectororm.com/docs/1.x/orm/relationships
