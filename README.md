# Hector ORM Agent Skills

This repository contains the official [hectororm skill](skills/hectororm/SKILL.md) for [Hector ORM](https://gethectororm.com).
The skill uses the [Agent Skills](https://agentskills.io) format.

The [Hector ORM documentation](https://gethectororm.com/llms.txt) describes the available APIs.
The skill helps an AI coding agent select the correct API for a task.
For example, the agent can use `exists()` to check for open invoices without loading the invoice data.

The task table in `SKILL.md` identifies the reference files for each task.
The files cover setup, schema inspection, entity mapping, queries, collections, writes, migrations,
tests, troubleshooting, and upgrades.

## Compatibility

Use the `1.x` branch for Hector ORM 1.x or its standalone components.
The skill and the Hector ORM packages have separate version numbers.

The examples target Hector ORM 1.7. Use the latest patch release of your minor version.
The CI workflow runs the PHP examples with PHP 8.4 and SQLite.
It uses the latest `hectororm/hectororm` 1.7 release and the `1.x` development version.
Before you use an example, check that your package version includes the necessary API.

## Installation

Select the method for your agent. Run the commands from the root directory of your PHP project.

| Agent or tool | Method | Updates |
|---|---|---|
| OpenCode | [Catalog](#opencode) | Automatic |
| Claude Code | [Plugin](#claude-code) | `claude plugin update hectororm@hectororm` |
| Codex | [Plugin](#codex) | `codex plugin marketplace upgrade hectororm` |
| Other agents | [Copy of the skill](#other-agents) | `npx skills update` |
| PHP projects | [Composer package](#composer) | `composer update` |

### OpenCode

Add the catalog to the `skills` list in `opencode.json`:

```json
{
  "$schema": "https://opencode.ai/config.json",
  "skills": ["https://raw.githubusercontent.com/hectororm/skills/1.x/skills/"]
}
```

OpenCode downloads the skill and updates it when the catalog changes.

### Claude Code

```bash
claude plugin install hectororm --marketplace hectororm/skills
```

This command requires Claude Code 2.1.275 or later. In a session, the skill is `/hectororm:hectororm`.

### Codex

```bash
codex plugin marketplace add hectororm/skills
codex plugin add hectororm@hectororm
```

### Other agents

These commands copy the skill to `.agents/skills/hectororm/`.
Agents that use the [Agent Skills](https://agentskills.io) format read this directory.

| Tool | Command |
|---|---|
| `npx` | `npx skills add hectororm/skills` |
| GitHub CLI | `gh skill install hectororm/skills hectororm` |

To install a specific version with the GitHub CLI, replace `TAG` with a release tag or a commit SHA:

```bash
gh skill install hectororm/skills hectororm@TAG
```

For manual installation, copy `skills/hectororm/` from this repository to `.agents/skills/hectororm/`.
Include the `references/` directory.

### Composer

The `hectororm/skills` package contains the skill and its reference files.
It has no runtime dependencies. The [llm/skills](https://packagist.org/packages/llm/skills) plugin is optional.

Select one command:

| Packages to install | Command |
|---|---|
| Skill only | `composer require --dev hectororm/skills` |
| Skill and plugin | `composer require --dev hectororm/skills llm/skills` |

Before the first stable release, use `hectororm/skills:1.x-dev` as the package name in these commands.

Composer installs the skill in `vendor/hectororm/skills/skills/hectororm/`.
Select one of the following methods to make the skill available to the agent.

**With the plugin:** The plugin reads `extra.skills.source` in `composer.json` to find the skill.
Run this command to copy the skill to the directory that the agent uses:

```bash
composer skills:update hectororm/skills
```

**Without the plugin:** Configure the agent to read the skill from the Composer installation directory.
If the agent uses `.agents/skills/`, you can use a symbolic link instead:

```bash
mkdir -p .agents/skills
ln -s ../../vendor/hectororm/skills/skills/hectororm .agents/skills/hectororm
```

The symbolic link stays valid when Composer updates the package.

### Check the installation

1. Make sure that the agent lists `hectororm` as an available skill.
2. Give the agent this task:

   > Use the `hectororm` skill. Write a query to check if account 42 has open invoices.

3. Make sure that the query uses `exists()`.
4. Make sure that the query selects only open invoices for account 42.

## Maintenance

### Check the repository

The continuous integration (CI) workflow checks the Composer manifest and the release archive.
It also checks the [Agent Skills metadata](https://agentskills.io/specification), the reference links,
and the PHP syntax in the examples. Then it runs each PHP example in the reference files.

For local checks, install Composer, `skills-ref`, and PHP with the `pdo_sqlite` extension.
Run these commands from the root directory of this repository:

```bash
composer validate --strict
agentskills validate skills/hectororm
php .github/check-references.php
php .github/build-catalog.php
composer update
vendor/bin/phpunit
```

`build-catalog.php` writes `skills/index.json`, the catalog that OpenCode reads.
If you change a file of the skill, run this script and commit the result. The CI workflow fails if the catalog is out of date.

#### Example scenarios

Each PHP example has a scenario in `tests/examples/`. The file name is the name of the reference file.
The key of the scenario is the position of the example in that file.
A scenario sets the variables that the example uses, runs the example, and checks the result.
The database schema and the default entities are in `tests/fixtures/`.

- If an example has no scenario, the test fails.
- If an example causes a PHP warning or a deprecation notice, the test fails.
- If an example cannot run on SQLite, skip its scenario and give the reason.
- If you add or remove an example, update the keys of the scenarios that follow it.

### Update the skill for a Hector ORM 1.x release

1. Read the changelog for each package that changed.
2. Compare the method signatures in the release with the examples in the reference files.
3. Update the applicable reference files.
4. For each new API, specify the first version that includes it.
5. Update the task table in `SKILL.md` if necessary.
6. Add or update the scenario for each changed example. Run the scenarios with the new package versions.
7. For each example, test a failure condition or a record that the query must exclude.
8. If the result depends on the database driver, also test the example with MySQL in a local project.
9. For a new minor version, update the target version in this file, in `SKILL.md`, and in the CI workflow.

### Test changes to the agent instructions

1. Prepare two clean copies of the same project revision.
2. Install the skill in one copy only.
3. Use the same model, agent mode, and tools for both tests.
4. Give the agent the same task in each copy.
5. Compare the code, the query scope, and the test results.
6. If both solutions meet the requirements, compare the time and cost.

Keep the test data and the agent transcripts on your local system.

## License

The [MIT License](LICENSE) applies to this repository.
