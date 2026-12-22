# Upgrading Hector within 1.x

## Establish the change

1. Read `composer.json`, `composer.lock`, PHP constraints, extensions, driver and server versions. Compare
   the installed packages with the requested **release**. `hectororm/hectororm` replaces the split
   packages; do not install both forms to satisfy a missing class.
2. Read each intervening release's root and affected package changelogs. Check named arguments,
   interfaces implemented by the project, deprecated calls and changes in SQL or stored values.
   Development-branch code is not proof of availability in a tag.
3. Run current tests and representative queries with deprecations visible. Save the baseline outputs,
   including raw values and failure cases, before changing dependencies.

For example, when moving a project using the full package to 1.7.0:

```bash
composer show 'hectororm/*'
composer prohibits hectororm/hectororm 1.7.0
composer require hectororm/hectororm:1.7.0 --dry-run
```

`prohibits` identifies blocking constraints. Respect the project's version policy: if the target already
fits, preview `composer update hectororm/hectororm --dry-run` and check the resolved version. Otherwise
change the direct constraint deliberately. For split packages, resolve the affected siblings together;
recent releases use `self.version` for internal dependencies. Inspect unrelated lockfile changes.

## Example review: 1.6 to 1.7

- Replace deprecated fetch lock arguments with fluent calls **without changing wait behavior**. For a
  blocking read, `fetchOne(lock: true, skipLocked: false)` becomes `forUpdate()->fetchOne()`. Legacy
  `lock: true` alone could skip locked rows; use `forUpdate(skipLocked: true)` to retain that intent.
- Check third-party `DriverCapabilities` implementations for new methods, even on a minor upgrade.
- Test date/time storage and bound conditions against the configured connection timezone. Inspect pivot
  writes that supplied keys as extra data. Do not opt into version columns without a schema migration.
- When crossing earlier releases, check implicit `HasMany` removal and `BelongsTo` inversions (1.5),
  and manual nested `rollBack()` calls (1.6). Make intended deletion and rollback scope explicit.

## Verify and roll out

Apply the scoped dependency change in an isolated checkout. Run `composer check-platform-reqs`, tests,
static analysis and the same database checks. Compare old/new results, event counts, generated SQL,
pagination boundaries, locking and migration behavior. Confirm the lockfile resolves the intended tags.
Refresh schema caches and workers where needed. Keep dependency rollback (restore manifest and lock,
then `composer install`) separate from database rollback. Adopt new APIs only after compatibility is
established.

Release example: https://github.com/hectororm/hectororm/blob/v1.7.0/CHANGELOG.md
