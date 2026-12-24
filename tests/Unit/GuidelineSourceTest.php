<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;

use function Tests\Support\expectMarkdownLinks;
use function Tests\Support\skillMetadata;

test('indexes each authored guideline once in delivery order', function (): void {
    $files = new Filesystem();
    $source = dirname(__DIR__, 2) . '/resources/guidelines';
    $lines = file("$source/_index.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $entries = array_values(array_filter(
        array_map(trim(...), $lines),
        static fn(string $line): bool => $line !== '' && !str_starts_with($line, '#'),
    ));

    expect($entries)->toBe(['_core/core.md', 'laravel/core.md', 'laravel/macros.md', 'nuxt-ui/core.md'])
        ->and(array_map(static fn(string $file): string => substr($file, strlen($source) + 1), $files->glob("$source/*/*.md")))
        ->toEqualCanonicalizing($entries);

    $bodies = [];
    foreach ($entries as $entry) {
        expect("$source/$entry")->toBeFile();
        $body = trim($files->get("$source/$entry"));
        expect($body)->not->toBe('');
        $bodies[] = preg_replace('/\s+/u', ' ', $body);
    }

    expect($bodies)->toBe(array_unique($bodies));
});

test('ships unique indexed skills and keeps the entrypoints readable', function (): void {
    $files = new Filesystem();
    $root = dirname(__DIR__, 2);
    $skills = "$root/resources/boost/skills";
    $index = $files->get("$skills/README.md");
    $ids = [];

    foreach ($files->glob("$skills/*/SKILL{.md,.blade.php}", GLOB_BRACE) as $path) {
        $body = $files->get($path);
        if (str_ends_with($path, '.blade.php')) {
            expect(preg_match('/\A@if\([^\r\n]+\)\R(.*)\R@endif\s*\z/s', $body, $matches))
                ->toBe(1, "Invalid conditional skill at $path");
            $body = $matches[1];
        }

        $id = skillMetadata($body)['name'];
        expect($id)->toBe(basename(dirname($path)))
            ->and($index)->toContain("`$id`");
        $ids[] = $id;
    }

    expect($ids)->toBe(array_unique($ids))
        ->and($ids)->toContain('laravel-php-style', 'laravel-sail-and-tests', 'laravel-queues', 'spatie-laravel-data')
        ->not->toContain(
            'plan',
            'review',
            'commit',
            'laravel-array-macros',
            'ssd-for-laravel',
            'laravel-data-development'
        );
});

test('resolves links in authored guidelines, skills and package documentation', function (): void {
    $files = new Filesystem();
    $root = dirname(__DIR__, 2);
    $skills = "$root/resources/boost/skills";
    $paths = [
        "$root/README.md",
        "$root/AGENTS.md",
        "$root/.ai/skills/laravel-php-style/SKILL.md",
        "$skills/README.md",
        ...$files->glob("$root/docs/*.md"),
        ...$files->glob("$root/resources/guidelines/*/*.md"),
        ...$files->glob("$skills/*/SKILL{.md,.blade.php}", GLOB_BRACE),
        ...$files->glob("$skills/*/references/*.md"),
    ];

    foreach ($paths as $path) {
        expectMarkdownLinks($files, $path);
    }
});
