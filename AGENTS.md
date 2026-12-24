# Repository Guidelines

## Purpose

`pepperfm/ai-guidelines` is the shared source of AI guidance used by downstream Laravel projects. Treat guideline/skill edits as product changes: stale or overly broad instructions are multiplied across every consumer.

## Architecture

```text
bin/                          # Composer CLI entrypoint
src/Cli/                      # CLI, config, installer, presets
resources/guidelines/         # authored always-on guideline sources
resources/boost/guidelines/   # generated Boost entrypoint only
resources/boost/skills/       # modular on-demand skills
resources/boost/output-styles/# output styles
scripts/                      # developer generator
tests/                        # Pest source, CLI and Boost tests
```

### Source vs generated files

- Edit `resources/guidelines/**/*.md`.
- Do **not** edit `resources/boost/guidelines/core.blade.php` by hand.
- Rebuild it with `composer build-guidelines`.
- Keep authored `.md` files out of `resources/boost/guidelines/`; Boost scans that directory and would duplicate context.

## Guidance design

- Always-on guidelines contain only durable invariants.
- Detailed PHP/Laravel conventions belong in `laravel-php-style`.
- Command/test workflows belong in `laravel-sail-and-tests`.
- Fast-moving library/component APIs belong in MCP or version-aware official docs.
- Do not add a skill just to mirror external documentation.
- Project-specific file paths/classes do not belong in this shared package unless they describe this repository itself.
- If a guideline mentions an API, prefer rules that tell the agent how to determine the installed version instead of hard-coding a current major.

Nuxt UI skills are intentionally not shipped. Keep only minimal integration invariants in the `nuxt-ui` preset and rely on current MCP/docs for component API.

## Coding style

- PHP 8.4+, `declare(strict_types=1);`.
- PSR-12 formatting, 4-space indentation, one class per file.
- CLI option names use kebab-case.
- Prefer small explicit changes over adding abstraction to the installer.

## Verification

Use PHP 8.6 with this checkout's Composer dev dependencies.

```bash
composer install
composer test
composer validate
```

Rebuild and verify the shipped artifact when guideline sources change.

```bash
composer build-guidelines
composer check-guidelines
```

Use `composer test -- --filter=CliSyncTest` for focused CLI checks. Run `php -l` on modified PHP files. When Pun is installed, run `pun format --test` and `pun lint` with the root `pun.toml`. Run both commands with the explicit path `bin/pfm-guidelines` to check the extensionless entrypoint. Boost fixtures use the installed dev packages in temporary projects.

## Pull requests

- Keep commit messages short and imperative.
- Explain downstream behavior changes in the PR body.
- Update `README.md` whenever CLI/preset/package behavior changes.
