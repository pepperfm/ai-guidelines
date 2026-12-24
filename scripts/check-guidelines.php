#!/usr/bin/env php
<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;

function check(bool $valid, string $reason): void
{
    if (!$valid) {
        throw new RuntimeException($reason);
    }
}

/** @return array{int, string} */
function run(array $arguments, ?string $cwd = null, string $binary = PHP_BINARY): array
{
    $process = proc_open([$binary, ...$arguments], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $cwd);
    check(is_resource($process), "Cannot start $binary");
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);

    return [proc_close($process), $output];
}

function removeFixture(string $path): void
{
    if (!is_dir($path) || is_link($path)) {
        unlink($path);
        return;
    }

    foreach (new FilesystemIterator($path) as $entry) {
        removeFixture($entry->getPathname());
    }

    rmdir($path);
}

/** @return array{name: string, description: string} */
function skillMetadata(string $markdown): array
{
    check((bool) preg_match('/\A---\h*\R(.*?)\R---\h*(?:\R|$)/s', $markdown, $matches), 'Missing skill frontmatter');
    if (class_exists(Yaml::class)) {
        $metadata = Yaml::parse($matches[1]);
    } else {
        $metadata = [];
        foreach (['name', 'description'] as $field) {
            if (preg_match("/^{$field}:\\h*(.+)$/m", $matches[1], $value)) {
                $metadata[$field] = trim($value[1], " \t\r\n'\"");
            }
        }
    }

    foreach (['name', 'description'] as $field) {
        check(is_array($metadata) && is_string($metadata[$field] ?? null) && trim($metadata[$field]) !== '', "Invalid skill $field");
    }

    return $metadata;
}

function checkLinks(string $path, string $markdown): void
{
    preg_match_all('~\]\(([^ )]+\.md)(?:#([^ )]+))?\)~', $markdown, $links, PREG_SET_ORDER);
    foreach ($links as $link) {
        [, $file] = $link;
        if (str_starts_with($file, 'https://') || str_starts_with($file, 'http://')) {
            continue;
        }

        $target = dirname($path) . '/' . rawurldecode($file);
        check(is_file($target), "Broken link in $path: $file");
        if (isset($link[2])) {
            preg_match_all('/^#{1,6}\h+(.+)$/m', file_get_contents($target), $heads);
            $anchors = array_map(static function (string $title): string {
                $title = mb_strtolower(trim($title));
                return str_replace(' ', '-', preg_replace('/[^\pL\pN _-]/u', '', $title));
            }, $heads[1]);
            check(in_array(rawurldecode($link[2]), $anchors, true), "Broken anchor in $path: $link[0]");
        }
    }
}

function expectedFailure(Closure $exercise, string $reason): void
{
    try {
        $exercise();
    } catch (Exception) {
        return;
    }

    throw new RuntimeException($reason);
}

function checkIndex(string $source, array $expected): void
{
    $index = file($source . '/_index.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $entries = array_values(array_filter(array_map('trim', $index), static fn (string $path): bool => $path !== '' && !str_starts_with($path, '#')));
    check($entries === $expected, 'Unexpected, duplicated or out-of-order sources in _index.txt');
    foreach ($entries as $path) {
        check(is_file($source . '/' . $path), "Missing indexed source $path");
    }
}

function checkContents(string $root, string $fixture): void
{
    $resources = $root . '/resources';
    $source = $resources . '/guidelines';
    $order = ['_core/core.md', 'laravel/core.md', 'laravel/macros.md', 'nuxt-ui/core.md'];
    checkIndex($source, $order);
    file_put_contents($fixture . '/_index.txt', implode("\n", [...$order, $order[0]]));
    expectedFailure(static fn () => checkIndex($fixture, $order), 'Duplicate index entry passed');
    file_put_contents($fixture . '/_index.txt', implode("\n", $order));
    expectedFailure(static fn () => checkIndex($fixture, $order), 'Missing index source passed');

    $skills = glob($resources . '/boost/skills/*/SKILL{.md,.blade.php}', GLOB_BRACE);
    $ids = [];
    foreach ($skills as $path) {
        $markdown = file_get_contents($path);
        if (str_ends_with($path, '.blade.php')) {
            check(preg_match('/\A@if\([^\r\n]+\)\R(.*)\R@endif\s*\z/s', $markdown, $matches) === 1, "Invalid conditional skill $path");
            $markdown = $matches[1];
        }
        $metadata = skillMetadata($markdown);
        $name = $metadata['name'];
        check(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $name) === 1, "Invalid skill ID $name");
        check(basename(dirname($path)) === $name && !in_array($name, $ids, true), "Invalid or duplicate skill ID $name");
        $ids[] = $name;
    }

    foreach (['commit', 'plan', 'review', 'laravel-array-macros', 'laravel-commands-and-tests'] as $removed) {
        check(!is_dir($resources . '/boost/skills/' . $removed), "Unexpected skill directory $removed");
    }
    foreach (['laravel-php-style', 'laravel-queues', 'laravel-sail-and-tests', 'spatie-laravel-data'] as $name) {
        check(in_array($name, $ids, true), "Missing skill $name");
    }
    foreach ($ids as $name) {
        $readme = file_get_contents($resources . '/boost/skills/README.md');
        check(str_contains($readme, '`' . $name . '`'), "Missing index entry for $name");
    }

    expectedFailure(static fn () => skillMetadata("---\nname: invalid\n---\n"), 'Missing description passed');
    expectedFailure(static fn () => skillMetadata("---\nname: invalid\n"), 'Unclosed frontmatter passed');
    if (class_exists(Yaml::class)) {
        expectedFailure(static fn () => skillMetadata("---\nname: [unclosed\ndescription: invalid\n---\n"), 'Malformed YAML passed');
    }
    expectedFailure(static fn () => checkLinks($fixture . '/SKILL.md', '[link](never-present.md)'), 'Missing reference passed');
    $localSkill = $root . '/.ai/skills/laravel-php-style/SKILL.md';
    checkLinks($localSkill, file_get_contents($localSkill));
    checkLinks($localSkill, '[Imports](references/foundations.md#imports)');

    $alwaysOn = glob($source . '/*/*.md');
    $references = glob($resources . '/boost/skills/*/references/*.md');
    $documents = [...$alwaysOn, ...$skills, ...$references];
    sort($documents);
    $seen = [];
    $budgets = ['_core/core.md' => 2048, 'laravel/core.md' => 1536, 'nuxt-ui/core.md' => 1024];
    foreach ($documents as $path) {
        $markdown = file_get_contents($path);
        checkLinks($path, $markdown);
        $relative = substr($path, strlen($root) + 1);
        $normalized = trim(preg_replace('/\s+/', ' ', $markdown));
        if (isset($seen[$normalized])) {
            fwrite(STDERR, "WARN Duplicate content: $relative and {$seen[$normalized]}\n");
        }
        $seen[$normalized] = $relative;
        printf("%5d bytes %3d lines %s\n", strlen($markdown), substr_count($markdown, "\n"), $relative);

        $budget = $budgets[substr($path, strlen($source) + 1)] ?? null;
        if ($budget !== null && strlen($markdown) > $budget) {
            fwrite(STDERR, "WARN Above guideline size target ($budget bytes): $relative\n");
        }
    }

    foreach (['README.md', 'AGENTS.md', 'resources/boost/skills/README.md', 'docs/upgrade.md', 'docs/guideline-coverage.md'] as $path) {
        $markdown = file_get_contents($root . '/' . $path);
        checkLinks($root . '/' . $path, $markdown);
    }
}

function checkGenerator(string $root, string $fixture): void
{
    $builder = $root . '/scripts/build-boost-guidelines.php';
    $generated = $root . '/resources/boost/guidelines';
    check(glob($generated . '/*') === [$generated . '/core.blade.php'], 'Unexpected generated guideline files');
    [$status, $output] = run([$builder, '--check'], $root);
    check($status === 0, $output);

    $out = $fixture . '/core.blade.php';
    $arguments = [$builder, '--out=' . $out];
    [$status, $output] = run([...$arguments, '--check'], $root);
    check($status === 1 && !file_exists($out), "Stale check wrote a file or returned the wrong status: $output");
    [$status, $output] = run([...$arguments, '--dry-run'], $root);
    check($status === 0 && !file_exists($out), "Dry run wrote a file or failed: $output");
    [$status, $output] = run($arguments, $root);
    check($status === 0, $output);
    $first = file_get_contents($out);
    check($first === file_get_contents($generated . '/core.blade.php'), 'Fixture build differs from the shipped file');
    [$status, $output] = run($arguments, $root);
    check($status === 0 && file_get_contents($out) === $first, "Build is non-deterministic: $output");

    $lines = explode("\n", $first, 5);
    check(str_contains($lines[3], sha1(rtrim($lines[4], "\n"))), 'Generated checksum mismatch');
    file_put_contents($fixture . '/unsafe.md', '@endverbatim');
    file_put_contents($fixture . '/_index.txt', "unsafe.md\n");
    [$status, $output] = run([...$arguments, '--src=' . $fixture], $root);
    check($status === 2 && file_get_contents($out) === $first, "Unsafe Markdown was written: $output");
}

$root = dirname(__DIR__);
$fixture = realpath(sys_get_temp_dir()) . '/pfm-guidelines-' . bin2hex(random_bytes(8));
check(mkdir($fixture, 0700), 'Cannot create disposable fixture');
$exit = 0;
try {
    if (isset($argv[1])) {
        $autoload = realpath($argv[1]);
        check($autoload !== false, 'Laravel/Boost autoloader not found');
        require $autoload;
    }
    if (!class_exists(Yaml::class)) {
        fwrite(STDERR, "WARN Full YAML and Boost checks skipped. Pass an isolated Laravel/Boost vendor/autoload.php.\n");
    }

    checkContents($root, $fixture);
    checkGenerator($root, $fixture);
    require __DIR__ . '/checks/cli.php';
    if (isset($argv[1])) {
        require __DIR__ . '/checks/boost.php';
    }
    foreach (array_slice($argv, 2) as $checkout) {
        if (str_starts_with($checkout, '--macros=')) {
            $macrosCheckout = substr($checkout, strlen('--macros='));
            require __DIR__ . '/checks/macros-boost.php';
        } else {
            $ssdCheckout = $checkout;
            require __DIR__ . '/checks/ssd-boost.php';
        }
    }
    echo "Guideline checks passed.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR ' . $e->getMessage() . "\n");
    $exit = 1;
} finally {
    removeFixture($fixture);
}
exit($exit);
