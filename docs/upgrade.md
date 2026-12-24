# Upgrading ai-guidelines

[Back to README](../README.md) · [Guideline coverage](guideline-coverage.md)

## Choose the installation path

For Boost, use package discovery and the project's standard `boost:update` command. For tools that read local `.ai/` files, use `pfm-guidelines sync`. Before combining the two, review which guideline and skill directories each agent reads. A local `.ai/skills` entry can take precedence over a package skill with the same ID. On the tested Boost versions, the exclusion list filters package entries before local skills are added.

The CLI option `--boost-update` has been removed. Run any needed Boost update as a separate command using the project's existing runner.

## Local rules and overrides

- Use the installed Boost version's package selection during `boost:install` or `boost:update`. Decline the package for a project that does not want its guidance. For an already selected package, inspect the supported selection flow before updating.
- When the installed Boost version supports it, configure `skills.exclude` and `guidelines.exclude` under the project's `boost` configuration, usually in `config/boost.php`. Use actual IDs, for example `laravel-php-style` for the package skill or `pepperfm/ai-guidelines/core` for the generated block. Edit the application's configuration and leave vendor files intact. Inspect the generated result and installed skill paths.
- A valid `.ai/skills/<id>/SKILL.md` with the same frontmatter `name` is a discovery override. The current Boost test checks that package exclusion leaves a local skill with that name available. Check the installed agent copy and its references after sync.
- For semantic priority, scope project conventions with the applicable `AGENTS.md` or `AGENTS.override.md` and local rules. A merged guideline may still contain the shared wording. Use local rules to define the contract and exclude truly inapplicable package guidance where supported.
- CLI writes independent local files. When using both delivery channels for separate tools, configure separate targets and review which copies each agent reads. The CLI installs neither Spatie Data nor SSD skills. Boost only discovers the PepperFM Spatie preferences when the project depends on Spatie Data. Select Spatie’s own package in Boost to install its API skill. SSD supplies its own package skill. If discovery is unavailable, consult the relevant installed package's README, code and tests under `vendor/`.
- `resources/boost/output-styles/` has styles for explicit use. The package's CLI and reviewed Boost discovery paths do not load them automatically. Requested and local response formats take precedence if a style is selected.

## Review ownership before a Boost update

1. Inspect the current `boost.json`, local `.ai/skills` and installed agent directories. Record the paths, link targets and local modifications. Boost can delete an installed skill directory when its tracked name disappears.
2. The package no longer supplies the generic `plan`, `review` and `commit` skills. Inspect each old entry separately. Resolve a link to the previous package path or compare the full installed directory with a clean installation of the same previous release through the same Boost version or CLI mode. Boost may format Markdown while copying. Verify extra files as well as `SKILL.md`.
3. For an unchanged proven package copy, allow the supported Boost cleanup or remove that individual stale copy after backing it up. For a custom or changed directory, preserve its contents and confirm how the installed Boost version handles its tracked entry before running update. Update stale selections or tracking only for the reviewed paths, through the configuration flow supported by the installed version.
4. For `laravel-queues`, compare the local and package text. Preserve project-specific runner, configuration and failure rules. Verify the path, contents and references loaded by the agent after switching. Keep the project's rule index and applicable local files.

The commands skill keeps the `laravel-sail-and-tests` ID. CLI has no ownership registry for old copies, and Boost may remove an entire previously tracked directory, including local additions. Keeping the ID ensures the new workflow can be adopted without a rename. Keep AI Factory's own workflows and Codex features available as before.

## Migrate the Macros skill

1. Upgrade to a release of `pepperfm/macros-for-laravel` containing `resources/boost/skills/laravel-array-macros/SKILL.md` before upgrading ai-guidelines to a release with the migration. Keep the existing Macros profile and runtime settings.
2. Before Composer or Boost hooks run, review `boost.json`, `.ai/skills/laravel-array-macros` (or the configured CLI target) and each enabled agent's skill directory. Resolve directory and file links, including dangling links into the old `vendor/pepperfm/ai-guidelines/resources/boost/skills/laravel-array-macros/`. Compare copied files and references with the old package as described above. Review any old standalone rule at `011-laravel-macros.md` or `laravel/macros.md` in the CLI guideline target.
3. Back up changes and merge them into real files under `.ai/skills/laravel-array-macros/` to retain a local override. Keep `name: laravel-array-macros` in valid skill frontmatter. Move or remove only verified stale package copies and links. Review any former CLI rule separately. With the Macros package selected, Boost can replace an old agent directory even when the ID stays the same. With the package unselected, Boost can remove the directory if the ID remains tracked. Use `boost:update --ignore-skills` if you need to update the guidelines before reviewing the skill paths.
4. For direct dependencies, select `pepperfm/macros-for-laravel` via `boost:install` or the interactive selection in `boost:update` where available. Keep `pepperfm/ai-guidelines` selected for the shared guidelines. Check the published source and references after sync. When Macros is transitive, unselected, or Boost is unavailable, use the installed skill or README under `vendor/pepperfm/macros-for-laravel/`.

The CLI option `--laravel-macros` and saved setting `laravel_macros` have been retired. Remove the flag from scripts and, optionally, the old key from configuration. Existing config files still load and `--write-config` omits the obsolete key. CLI sync leaves reviewed local Macros directories and old links for the project to handle.

## Preview a CLI sync

```bash
vendor/bin/pfm-guidelines sync --no-interaction --presets=laravel --dry-run
```

Use the project's stored presets and paths when they differ from the example. For a direct earlier package link under `resources/boost/guidelines`, CLI can repair the known broken guideline target. Other existing destinations are preserved by default. If a copy differs from the package, compare and merge the changes or replace only the files you have verified. `--force` overwrites existing file destinations in the selected sync scope, so check that scope before using it. Directory symlinks in a publish path are rejected. Use physical paths for custom absolute targets.

Sync may write `.pfm-guidelines.json` before it installs files when `--write-config` is specified. After a failure, inspect the saved configuration, resolve the reported path and rerun. Dry-run previews writes without changing files.

The CLI automatically reads `.pfm-guidelines.json`. To keep using a file named `.pepper-guidelines.json`, pass `--config=.pepper-guidelines.json` explicitly or rename it yourself to `.pfm-guidelines.json`. Existing settings with a `version` key remain readable. Saving drops that unused key.

## Verify the result

Review the generated `AGENTS.md`, applicable project rule index, installed skill IDs and references. Load the commands, PHP style and queues skills from the paths your agent will use. For Nuxt projects, check that the shared Nuxt section appears once. Compare affected tests, lint and project quality checks before removing any local guidance.

For changes in the ai-guidelines source checkout, run `composer test` with the development dependencies installed under PHP 8.6. Pest checks CLI and Boost delivery in temporary projects. Use `composer check-guidelines` to validate the generated artifact without writing. With Pun installed, check the package's PHP code with `pun format --test` and `pun lint`.
