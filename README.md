# pepperfm/ai-guidelines

Shared AI guidelines and skills for Laravel projects using Laravel Boost or a local publishing workflow. The published package supports PHP `^8.4`.

The package has three parts.

- **always-on guidelines** — short, stable invariants;
- **scoped guidelines** — project opt-in for the conditional Macros and Nuxt UI rules;
- **skills** — detailed workflows/style loaded only when relevant;
- **version-aware docs / MCP** — fast-moving framework and component APIs.

## Recommended usage with Laravel Boost

For a Laravel project that already uses Boost, add `pepperfm/ai-guidelines` as a dev dependency through the project's Composer workflow. Then run the project's usual command for `boost:update` as a separate step.

Select `pepperfm/ai-guidelines` in Boost if the project wants the shared package. The project can decline it, exclude supported package IDs or provide a local skill. For a Boost project, publish CLI copies only for a separate tool that needs them. See the [upgrade and override guide](docs/upgrade.md#local-rules-and-overrides).

In projects with `pepperfm/macros-for-laravel`, Boost renders the shared Macros preference. The Macros package supplies the `laravel-array-macros` skill. Select it separately in Boost for direct dependencies, or consult the installed package in `vendor/`. See the [Macros skill migration](docs/upgrade.md#migrate-the-macros-skill).

### Scoped guidelines

Opt in with `BOOST_RULES_SCOPED_GUIDELINES=true` or set `rules.scoped_guidelines` in the project's `config/boost.php`. Keep `boost.rules.enabled` enabled and run the project's usual `php artisan boost:update`.

Boost keeps shared core and Laravel skill routing in the main agent files. It writes the Macros rule for PHP paths and the Nuxt UI rule for frontend and server integration paths to `.ai/rules/boost/` when the respective dependencies are installed. Use `.ai/rules/index.md` before planning, editing, or reviewing to find rules by existing and planned paths and by task. Keep project-owned rules outside the Boost-managed directory.

Turning off scoped guidelines or rules and rerunning Boost restores the applicable rules inline and clears Boost-managed rule files. The CLI continues publishing plain Markdown for the chosen presets and does not manage scoped files or the index.

## Optional CLI

`pfm-guidelines` publishes local guideline and skill files in symlink or copy mode. Run it in the project's chosen environment. If the project uses Boost, update Boost separately through its existing workflow.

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

Boost includes the Nuxt UI guideline when its package scan sees `@nuxt/ui`. The CLI includes it when the `nuxt-ui` preset is selected. Use Nuxt UI MCP or matching official documentation for component APIs.

## Source layout

```text
resources/
├── guidelines/                    # authored guideline sources
│   ├── _core/core.md
│   ├── laravel/core.md
│   ├── laravel/macros.md           # conditional Boost rule, optionally scoped
│   └── nuxt-ui/core.md
└── boost/
    ├── guidelines/core.blade.php  # generated Boost package entrypoint
    └── skills/                    # modular agent skills
```

The authored markdown is deliberately **outside** `resources/boost/guidelines/`. Laravel Boost scans that directory, so storing both source markdown and the generated aggregate there duplicates the same instructions in generated agent context.

Rebuild the package guideline after changing `resources/guidelines/**`.

```bash
composer build-guidelines
composer check-guidelines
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

The CLI uses `.pfm-guidelines.json` by default. Select another file explicitly with `--config=<path>` and use `--write-config` to save settings during sync.

## Verification and upgrading

Use PHP 8.6 and Composer for development.

```bash
composer install
composer test
composer test -- --filter=BoostPackageDiscoveryTest
```

Pest runs source, generator and CLI checks plus real Boost discovery and delivery. The suite uses this checkout's dev dependencies. Laravel and Boost provide the integration runtime, and the published Macros, SSD and Spatie Data packages supply the SDK skills tested by Composer fixtures. Each fixture installs locally from the root `vendor/` with network access, Composer plugins and scripts disabled. Installation of the development dependencies is the only setup step.

For formatting and linting this checkout with an existing Pun installation, use the root `pun.toml`.

```bash
pun format --test
pun lint
pun format --test bin/pfm-guidelines
pun lint bin/pfm-guidelines
```

Pun 0.4.7 accepts the extensionless CLI entrypoint when given its file path explicitly.

| Documentation | Contents |
|---|---|
| [Upgrade guide](docs/upgrade.md) | Choose a delivery channel and review stale skill ownership before syncing |
| [Guideline coverage](docs/guideline-coverage.md) | Rule locations, compatibility checks and size comparison |
| [Codex Desktop scenarios](docs/dto-agent-scenarios.md) | Six reproducible tasks for manual DTO and project override checks |

## License

[MIT](LICENSE)
