# pepperfm/ai-guidelines

Shared AI guidelines and skills for Laravel projects using Laravel Boost or a local publishing workflow. This checkout requires PHP 8.4 or newer in the 8.x series.

The package has three parts.

- **always-on guidelines** — short, stable invariants;
- **skills** — detailed workflows/style loaded only when relevant;
- **version-aware docs / MCP** — fast-moving framework and component APIs.

## Recommended usage with Laravel Boost

For a Laravel project that already uses Boost, installing the package is enough for shared package guidance:

```bash
composer require --dev pepperfm/ai-guidelines
php artisan boost:update
```

Select `pepperfm/ai-guidelines` in Boost if the project wants the shared package. The project can decline it, exclude supported package IDs or provide a local skill. For a Boost project, publish CLI copies only for a separate tool that needs them. See the [upgrade and override guide](docs/upgrade.md#local-rules-and-overrides).

In projects with `pepperfm/macros-for-laravel`, Boost renders the shared Macros preference. The Macros package supplies the `laravel-array-macros` skill. Select it separately in Boost for direct dependencies, or consult the installed package in `vendor/`. See the [Macros skill migration](docs/upgrade.md#migrate-the-macros-skill).

## Optional CLI

`pfm-guidelines` is kept for projects/tools that need physical guideline files in `.ai/guidelines` (symlink or copy mode).

```bash
vendor/bin/pfm-guidelines
```

Choose from the following presets.

- `laravel` — minimal Laravel/Boost/version-aware rules;
- `nuxt-ui` — minimal Laravel + Inertia integration invariants. Nuxt UI API details are intentionally fetched from current MCP/docs instead of bundled skills.

Publish local files for a tool that reads `.ai/`.

```bash
vendor/bin/pfm-guidelines sync --no-interaction --mode=symlink --presets=laravel,nuxt-ui
```

### Skills

The Laravel CLI preset publishes `laravel-php-style`, `laravel-sail-and-tests` and `laravel-queues`. The `spatie-laravel-data` preferences skill is published through Boost only when Spatie Data is installed; select Spatie’s own `laravel-data-development` via Boost for library API guidance. `ssd-for-laravel` supplies its own skill. Existing project conventions and DTO contracts guide the choice of implementation.

Boost includes the Nuxt UI guideline when its package scan sees `@nuxt/ui`. If its renderer lacks the package query, the guideline describes its own applicability. The CLI includes it when the `nuxt-ui` preset is selected. Use Nuxt UI MCP or matching official documentation for component APIs.

## Source layout

```text
resources/
├── guidelines/                    # authored guideline sources
│   ├── _core/core.md
│   ├── laravel/core.md
│   ├── laravel/macros.md           # conditional Boost rule
│   └── nuxt-ui/core.md
└── boost/
    ├── guidelines/core.blade.php  # generated Boost package entrypoint
    └── skills/                    # modular agent skills
```

The authored markdown is deliberately **outside** `resources/boost/guidelines/`. Laravel Boost scans that directory, so storing both source markdown and the generated aggregate there duplicates the same instructions in generated agent context.

Rebuild the package guideline after changing `resources/guidelines/**`:

```bash
php scripts/build-boost-guidelines.php
```

Check without writing:

```bash
php scripts/build-boost-guidelines.php --check
```

## CLI commands

```bash
vendor/bin/pfm-guidelines init
vendor/bin/pfm-guidelines sync
vendor/bin/pfm-guidelines list
vendor/bin/pfm-guidelines help
```

Common options include the following.

- `--presets=laravel,nuxt-ui`
- `--preset=laravel`
- `--mode=symlink|copy`
- `--layout=flat-numbered|folders`
- `--target=.ai/guidelines`
- `--skills[=true|false]`
- `--skills-target=.ai/skills`
- `--write-config`
- `--force`
- `--dry-run`
- `--no-interaction`
- `--boost-update`

Configuration is stored in `.pfm-guidelines.json` when requested.

## Verification and upgrading

```bash
php scripts/check-guidelines.php
php scripts/check-guidelines.php /path/to/laravel-fixture/vendor/autoload.php
php scripts/check-guidelines.php /path/to/laravel-fixture/vendor/autoload.php /path/to/ssd-for-laravel
php scripts/check-guidelines.php vendor/autoload.php --macros=../macros-for-laravel
```

The first command checks source structure, generated output and CLI behavior. Pass the autoloader of a trusted installed Laravel/Boost environment for full YAML validation and integration checks in temporary fixtures. Add the SSD checkout path or `--macros` with the Macros checkout path to check Composer delivery, Boost selection and local overrides. Use a PHP version that meets the respective package's requirements.

| Documentation | Contents |
|---|---|
| [Upgrade guide](docs/upgrade.md) | Choose a delivery channel and review stale skill ownership before syncing |
| [Guideline coverage](docs/guideline-coverage.md) | Rule locations, compatibility checks and size comparison |
| [Codex Desktop scenarios](docs/dto-agent-scenarios.md) | Six reproducible tasks for manual DTO and project override checks |

## License

[MIT](LICENSE)
