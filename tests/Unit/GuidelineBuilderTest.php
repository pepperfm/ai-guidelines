<?php

declare(strict_types=1);

use Tests\Support\ProjectFixture;

beforeEach(function (): void {
    $this->project = new ProjectFixture();
    $this->builder = [PHP_BINARY, ProjectFixture::REPOSITORY . '/scripts/build-boost-guidelines.php'];
});

afterEach(function (): void {
    $this->project->cleanup();
});

test('ships one generated artifact and checks it without writing', function (): void {
    $directory = ProjectFixture::REPOSITORY . '/resources/boost/guidelines';
    $shipped = "$directory/core.blade.php";
    expect($this->project->files->glob("$directory/*"))->toBe([$shipped]);
    $content = $this->project->files->get($shipped);

    $this->project->process([...$this->builder, '--check'])->mustRun();

    expect($this->project->files->get($shipped))->toBe($content);
});

test('builds deterministically from the authored sources', function (): void {
    $out = $this->project->path . '/core.blade.php';
    $command = [...$this->builder, "--out=$out"];
    $this->project->process($command)->mustRun();
    $first = $this->project->files->get($out);

    $this->project->process($command)->mustRun();
    expect($this->project->files->get($out))->toBe($first)
        ->toBe($this->project->files->get(ProjectFixture::REPOSITORY . '/resources/boost/guidelines/core.blade.php'));
});

test('discovers Markdown in order when no explicit index is supplied', function (): void {
    $root = $this->project->path;
    foreach (['laravel/more.md', '_core/core.md', 'laravel/core.md', 'laravel/README.md'] as $file) {
        $this->project->files->ensureDirectoryExists(dirname("$root/$file"));
        $this->project->files->put("$root/$file", $file);
    }

    $this->project->process([...$this->builder, "--src=$root", "--out=$root/core.blade.php"])->mustRun();

    $generated = $this->project->files->get("$root/core.blade.php");
    preg_match_all('/<!-- BEGIN: (.+) -->/', $generated, $matches);
    expect($matches[1])->toBe(['_core/core.md', 'laravel/core.md', 'laravel/more.md']);
});

test('reports a stale artifact on stderr and previews a build without writing', function (): void {
    $out = $this->project->path . '/core.blade.php';
    $command = [...$this->builder, "--out=$out"];
    $check = $this->project->process([...$command, '--check', '--no-interaction']);

    expect($check->run())->toBe(1)
        ->and($check->getErrorOutput())->toContain('Output is stale')->not->toContain("\033[")
        ->and($check->getOutput())->toBe('')
        ->and($out)->not->toBeFile();

    $this->project->files->put($out, 'old content');
    $preview = $this->project->process([...$command, '--dry-run', '--no-interaction'])->mustRun();
    expect($preview->getOutput())->toContain('Would write')->not->toContain("\033[")
        ->and($this->project->files->get($out))->toBe('old content');
});

test('refuses invalid sources without replacing an existing artifact', function (string $index, string $source, string $error): void {
    $path = $this->project->path;
    $this->project->files->put("$path/_index.txt", $index);
    $this->project->files->put("$path/source.md", $source);
    $this->project->files->put("$path/core.blade.php", 'existing output');
    $process = $this->project->process([...$this->builder, "--src=$path", "--out=$path/core.blade.php"]);

    expect($process->run())->toBe(2)
        ->and($process->getErrorOutput())->toContain($error)
        ->and($this->project->files->get("$path/core.blade.php"))->toBe('existing output');
})->with([
    'unsafe Blade' => ["source.md\n", '@endverbatim', '@endverbatim'],
    'missing source' => ["source.md\nmissing.md\n", 'Test guideline', 'missing.md'],
    'duplicate source' => ["source.md\nsource.md\n", 'Test guideline', 'Duplicate source'],
]);
