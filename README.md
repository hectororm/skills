# Hector ORM Agent Skills

Official [Agent Skills](https://agentskills.io) for writing idiomatic [Hector ORM](https://gethectororm.com) code with
AI coding agents.

The [documentation](https://gethectororm.com/llms.txt) tells an agent which APIs exist. These skills tell it which one
to choose for a given task.

> **Status:** work in progress. No skill is published yet, see
> [hectororm/hectororm#222](https://github.com/hectororm/hectororm/issues/222).

## Compatibility

The `1.x` branch targets Hector ORM 1.x. Features that need a specific minor version are marked as such in each skill.

## Installation

Skills live in `skills/<skill-name>/SKILL.md` and can be installed with any tool that supports the Agent Skills format,
for example:

```bash
npx skills add hectororm/skills
```

```bash
gh skill install hectororm/skills
```

You can also copy a skill directory into your project's `.agents/skills/` directory.

## License

Released under the [MIT License](LICENSE).
