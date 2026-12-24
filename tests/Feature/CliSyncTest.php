<?php

declare(strict_types=1);

use Tests\Support\ProjectFixture;

use function Tests\Support\expectMarkdownLinks;

beforeEach(function (): void {
    $this->project = new ProjectFixture();
    $this->project->writeJson('composer.json', ['name' => 'fixture/cli']);
    $this->bin = [PHP_BINARY, ProjectFixture::REPOSITORY . '/bin/pfm-guidelines'];
    $this->sync = [...$this->bin, 'sync', '--no-interaction'];
});

afterEach(function (): void {
    $this->project->cleanup();
});

function addArtisanAndSailProbes(ProjectFixture $project): void
{
    $root = $project->path;
    $project->files->put("$root/artisan", '<?php file_put_contents(__DIR__ . "/artisan-called", "yes"); exit(17);');
    $project->files->ensureDirectoryExists("$root/vendor/bin");
    $project->files->put("$root/vendor/bin/sail", "#!/bin/sh\nprintf yes > sail-called\nexit 18\n");
    chmod("$root/vendor/bin/sail", 0755);
}

test('lists presets and initializes a Nuxt-only project without prompting', function (): void {
    $list = $this->project->process([...$this->bin, 'list', '--no-interaction'])->mustRun();
    expect($list->getOutput())->toContain('laravel', 'nuxt-ui')->not->toContain("\033[");

    $this->project->process([...$this->bin, 'init', '--no-interaction', '--presets=nuxt-ui'])->mustRun();

    $root = $this->project->path;
    expect("$root/.ai/guidelines/11-nuxt-ui.md")->toBeFile()
        ->and("$root/.ai/guidelines/10-laravel.md")->not->toBeFile()
        ->and("$root/.ai/skills/laravel-queues")->not->toBeDirectory()
        ->and("$root/.pfm-guidelines.json")->not->toBeFile();
});

test('publishes the selected presets and preserves local edits on repeat sync', function (string $mode, string $layout, array $rules): void {
    $root = $this->project->path;
    $command = [...$this->sync, '--presets=laravel,nuxt-ui', "--mode=$mode", "--layout=$layout"];
    $this->project->process($command)->mustRun();

    foreach ($rules as $destination => $source) {
        $path = "$root/.ai/guidelines/$destination";
        $published = $this->project->files->get($path);
        expect(is_link($path))
            ->toBe($mode === 'symlink')
            ->and($published)
            ->toBe($this->project->files->get(ProjectFixture::REPOSITORY . "/resources/guidelines/$source"))
            ->not->toMatch('/@(?:end)?(?:scoped|verbatim|if)\b/');
    }
    expect("$root/.ai/rules")->not->toBeDirectory()
        ->and("$root/vendor/laravel/boost")->not->toBeDirectory();

    $skills = "$root/.ai/skills";
    foreach (['laravel-php-style', 'laravel-sail-and-tests', 'laravel-queues'] as $name) {
        $entry = "$skills/$name/SKILL.md";
        expect($entry)->toBeFile()
            ->and(is_link($entry))->toBe($mode === 'symlink');
        expectMarkdownLinks($this->project->files, $entry);
    }
    foreach (['laravel-array-macros', 'spatie-laravel-data', 'ssd-for-laravel', 'plan', 'review', 'commit'] as $name) {
        expect("$skills/$name")->not->toBeDirectory();
    }

    $queued = "$skills/laravel-queues/SKILL.md";
    if ($mode === 'copy') {
        $this->project->files->put($queued, 'Local queue policy');
    }
    $previous = $this->project->files->get($queued);
    $this->project->files->put("$skills/laravel-queues/local.md", 'Additional policy');
    $this->project->process($command)->mustRun();

    expect($this->project->files->get($queued))->toBe($previous)
        ->and($this->project->files->get("$skills/laravel-queues/local.md"))->toBe('Additional policy');
})->with(['copy', 'symlink'])->with([
    'numbered' => ['flat-numbered', [
        '01-core.md' => '_core/core.md', '10-laravel.md' => 'laravel/core.md', '11-nuxt-ui.md' => 'nuxt-ui/core.md',
    ]],
    'folders' => ['folders', [
        '_core/core.md' => '_core/core.md', 'laravel/core.md' => 'laravel/core.md', 'nuxt-ui/core.md' => 'nuxt-ui/core.md',
    ]],
]);

test('preserves local Macros files and drops the obsolete setting when saving config', function (): void {
    $root = $this->project->path;
    $local = "$root/.ai/skills/laravel-array-macros";
    $this->project->files->ensureDirectoryExists("$local/references");
    $this->project->files->put("$local/SKILL.md", 'Edited local Macros skill');
    symlink('old-package/catalog.md', "$local/references/catalog.md");
    $this->project->writeJson('macros.json', ['presets' => ['laravel'], 'laravel_macros' => true]);

    $this->project->process([...$this->sync, '--config=macros.json', '--write-config'])->mustRun();

    expect($this->project->files->get("$local/SKILL.md"))->toBe('Edited local Macros skill')
        ->and(readlink("$local/references/catalog.md"))->toBe('old-package/catalog.md')
        ->and("$root/.ai/guidelines/011-laravel-macros.md")->not->toBeFile()
        ->and($this->project->files->json(path: "$root/macros.json", flags: JSON_THROW_ON_ERROR))
        ->not->toHaveKey('laravel_macros');
});

test('previews sync without writing or starting project commands', function (): void {
    $root = $this->project->path;
    addArtisanAndSailProbes($this->project);

    $this->project->process([...$this->sync, '--presets=laravel', '--write-config', '--dry-run'])->mustRun();

    expect("$root/.ai")->not->toBeDirectory()
        ->and("$root/.pfm-guidelines.json")->not->toBeFile()
        ->and("$root/artisan-called")->not->toBeFile()
        ->and("$root/sail-called")->not->toBeFile();
});

test('repairs a known old package link and leaves a foreign dangling link intact', function (): void {
    $root = $this->project->path;
    $this->project->files->ensureDirectoryExists("$root/rules");
    $package = realpath(ProjectFixture::REPOSITORY);
    symlink("$package/resources/boost/guidelines/_core/core.md", "$root/rules/01-core.md");
    symlink('custom-rule.md', "$root/rules/10-laravel.md");

    $this->project->process([...$this->sync, '--presets=laravel', '--target=rules', '--skills=false'])->mustRun();

    expect(realpath("$root/rules/01-core.md"))->toBe("$package/resources/guidelines/_core/core.md")
        ->and(readlink("$root/rules/10-laravel.md"))->toBe('custom-rule.md');
});

test('limits force to selected files and never replaces an unowned destination directory', function (): void {
    $root = $this->project->path;
    $this->project->files->ensureDirectoryExists("$root/rules");
    $this->project->files->ensureDirectoryExists("$root/rules/01-core.md");
    $this->project->files->put("$root/rules/01-core.md/custom", 'Directory-owned content');
    $this->project->files->put("$root/rules/10-laravel.md", 'Old Laravel copy');
    $this->project->files->put("$root/rules/11-nuxt-ui.md", 'Unselected rule');
    $command = [...$this->sync, '--presets=laravel', '--target=rules', '--mode=copy', '--skills=false', '--force'];

    expect($this->project->process($command)->run())->toBe(1)
        ->and($this->project->files->get("$root/rules/01-core.md/custom"))->toBe('Directory-owned content')
        ->and($this->project->files->get("$root/rules/10-laravel.md"))
        ->toBe($this->project->files->get(ProjectFixture::REPOSITORY . '/resources/guidelines/laravel/core.md'))
        ->and($this->project->files->get("$root/rules/11-nuxt-ui.md"))->toBe('Unselected rule');

});

test('rejects invalid options and a file blocking the destination', function (): void {
    $root = $this->project->path;
    $this->project->files->put("$root/blocking-file", 'custom');

    $invalid = $this->project->process([...$this->sync, '--presets=laravel', '--mode=invalid']);
    expect($invalid->run())->toBe(1)
        ->and($invalid->getErrorOutput())->toContain('--mode')->not->toContain("\033[")
        ->and($this->project->process([
            ...$this->sync, '--presets=laravel', '--target=blocking-file/guidelines', '--dry-run',
        ])->run())->toBe(1)
        ->and($this->project->files->get("$root/blocking-file"))->toBe('custom')
        ->and("$root/.ai")->not->toBeDirectory();

});

test('syncs files without invoking an available Artisan or Sail executable', function (): void {
    $root = $this->project->path;
    addArtisanAndSailProbes($this->project);

    $this->project->process([...$this->sync, '--presets=laravel', '--write-config'])->mustRun();

    expect("$root/.ai/guidelines/10-laravel.md")->toBeFile()
        ->and("$root/.pfm-guidelines.json")->toBeFile()
        ->and("$root/artisan-called")->not->toBeFile()
        ->and("$root/sail-called")->not->toBeFile();
});

test('publishes the same files in a project with custom Docker configuration', function (): void {
    $root = $this->project->path;
    $this->project->files->put("$root/compose.yaml", "services:\n  custom-php:\n    build: .\n");
    $this->project->files->put("$root/Dockerfile", "FROM scratch\n");
    $this->project->files->put("$root/artisan", '<?php file_put_contents(__DIR__ . "/artisan-called", "yes"); exit(17);');
    foreach (['docker', 'docker-compose'] as $command) {
        $this->project->files->put("$root/$command", "#!/bin/sh\nprintf yes > docker-called\nexit 19\n");
        chmod("$root/$command", 0755);
    }

    $this->project->process(
        [...$this->sync, '--presets=laravel', '--mode=copy'],
        ['PATH' => $root . PATH_SEPARATOR . getenv('PATH')],
    )->mustRun();

    expect($this->project->files->get("$root/.ai/guidelines/10-laravel.md"))
        ->toBe($this->project->files->get(ProjectFixture::REPOSITORY . '/resources/guidelines/laravel/core.md'))
        ->and("$root/artisan-called")->not->toBeFile()
        ->and("$root/docker-called")->not->toBeFile();
});

test('reads existing settings with a version key and omits the key when saving', function (): void {
    $root = $this->project->path;
    $this->project->writeJson('.pfm-guidelines.json', [
        'version' => 4,
        'presets' => ['laravel'],
        'skills' => false,
        'target' => 'saved-rules',
    ]);

    $this->project->process([...$this->sync, '--write-config'])->mustRun();

    $saved = $this->project->files->json(path: "$root/.pfm-guidelines.json", flags: JSON_THROW_ON_ERROR);
    expect($saved)->not->toHaveKey('version')
        ->toMatchArray(['presets' => ['laravel'], 'skills' => false, 'target' => 'saved-rules'])
        ->and("$root/saved-rules/10-laravel.md")->toBeFile()
        ->and("$root/.ai/skills")->not->toBeDirectory();
});

test('uses the old config filename only when explicitly selected and leaves it intact', function (): void {
    $root = $this->project->path;
    $this->project->writeJson('.pepper-guidelines.json', ['presets' => ['nuxt-ui'], 'target' => 'legacy']);
    $path = "$root/.pepper-guidelines.json";
    $original = $this->project->files->get($path);

    expect($this->project->process([...$this->sync, '--skills=false'])->run())->toBe(1)
        ->and("$root/legacy")->not->toBeDirectory()
        ->and("$root/.pfm-guidelines.json")->not->toBeFile();

    $this->project->process([...$this->sync, '--config=.pepper-guidelines.json', '--skills=false'])->mustRun();

    expect("$root/legacy/11-nuxt-ui.md")->toBeFile()
        ->and($this->project->files->get($path))->toBe($original);
});

test('preserves explicit config until requested to save and allows retry after a failed sync', function (): void {
    $root = $this->project->path;
    $this->project->writeJson('.pfm-guidelines.json', ['presets' => ['laravel'], 'target' => 'default-rules']);
    $default = $this->project->files->get("$root/.pfm-guidelines.json");
    $this->project->writeJson('custom.json', ['presets' => ['nuxt-ui'], 'target' => 'unused']);
    $original = $this->project->files->get("$root/custom.json");
    $this->project->files->ensureDirectoryExists("$root/protected");
    symlink("$root/protected", "$root/blocked");

    $retry = [...$this->sync, '--config=custom.json', '--presets=laravel', '--skills=false', '--target=blocked/rules'];
    expect($this->project->process($retry)->run())->toBe(1)
        ->and($this->project->files->get("$root/custom.json"))->toBe($original)
        ->and($this->project->process([...$retry, '--write-config'])->run())->toBe(1)
        ->and("$root/protected/rules")->not->toBeDirectory()
        ->and($this->project->files->json(path: "$root/custom.json", flags: JSON_THROW_ON_ERROR))
        ->toMatchArray(['target' => 'blocked/rules', 'presets' => ['laravel'], 'skills' => false])
        ->and($this->project->files->get("$root/.pfm-guidelines.json"))->toBe($default)
        ->and($this->project->files->delete("$root/blocked"))->toBeTrue();

    $this->project->process([...$this->sync, '--config=custom.json'])->mustRun();
    expect("$root/blocked/rules/10-laravel.md")->toBeFile();
});

test('refuses to write into a symlinked skill directory even in force mode', function (): void {
    $root = $this->project->path;
    $this->project->files->ensureDirectoryExists("$root/foreign");
    $this->project->files->ensureDirectoryExists("$root/skills");
    symlink("$root/foreign", "$root/skills/laravel-queues");

    expect($this->project->process([
        ...$this->sync, '--presets=laravel', '--skills-target=skills', '--force',
    ])->run())->toBe(1)
        ->and(readlink("$root/skills/laravel-queues"))->toBe("$root/foreign")
        ->and("$root/foreign/SKILL.md")->not->toBeFile();
});
