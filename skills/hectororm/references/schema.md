# Inspecting an existing database

Use the ORM's schema container to see the metadata used for mapping. For a live database check,
for example after a migration, generate a fresh `Schema` on the target connection. With standalone
`hectororm/schema`, use `(new Hector\Schema\Generator\Sqlite($connection))->generateSchema('main')`
or `(new Hector\Schema\Generator\MySQL($connection))->generateSchema($database)`.

## Read the table before choosing a mapping

```php
use Hector\Orm\Orm;

$schema = Orm::get()->getSchemaContainer()->getSchema($database, $connection->getName());
$table = $schema->getTable('invoice');
$primary = $table->getPrimaryIndex()?->getColumnsName();

$columns = [];
foreach ($table->getColumns() as $column) {
    $columns[$column->getName()] = [
        'type' => $column->getType(),
        'nullable' => $column->isNullable(),
        'autoIncrement' => $column->isAutoIncrement(),
    ];
}

$indexes = [];
foreach ($table->getIndexes() as $index) {
    $indexes[$index->getName()] = [$index->getType(), $index->getColumnsName()];
}
```

- Use `hasTable()` and `hasColumn()` when absence is expected. Check `hasDefault()` before reading
  `getDefault()`. For generated columns (since 1.5) inspect `isGenerated()` and `getGenerationExpression()`.
- Preserve primary key order for `find()` (`queries.md`). A missing primary index means the database
  has not supplied an entity identity. Check uniqueness before choosing a key in `entity.md`.
- For an upsert, check **all** unique indexes with `$table->getIndexes(\Hector\Schema\Index::UNIQUE)`
  as well as the primary key. For a query, compare the leading index columns with its filters and order,
  then verify the execution plan on representative data.

## Derive relationship columns

Start from the table that **holds** the foreign key. Keep each constraint separate, even when two
foreign keys point to the same table:

```php
$links = [];
foreach ($table->getForeignKeys() as $key) {
    $links[] = [
        'target' => $key->getReferencedTableName(),
        'columns' => array_combine($key->getColumnsName(), $key->getReferencedColumnsName()),
    ];
}
```

The pairs are in `HasOne` direction. Reverse them for the parent side and check whether the child
key is unique before choosing `HasOneChild` or `HasMany` (`relationships.md`).

For CHECK constraints (since 1.5), call `hasCheckMetadata()` before interpreting `getChecks()`.
Unknown metadata is different from a known empty list. Inspect `getExpression()` and `isEnforced()`
on each constraint; a name or enforcement state can be `null`.

Compare the discovered keys, defaults and constraints with the target engine's DDL before changing a
mapping or migration. Test a relationship with two rows sharing only part of a composite key.

Documentation: https://gethectororm.com/docs/1.x/components/schema
