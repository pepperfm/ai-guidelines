#!/usr/bin/env php
<?php

declare(strict_types=1);

use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Laravel\Prompts\Prompt;
use Symfony\Component\Console\Output\ConsoleOutput;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;

require __DIR__ . '/../vendor/autoload.php';

/**
 * Build `resources/boost/guidelines/core.blade.php` from markdown sources.
 *
 * Why:
 * - Laravel Boost package contract expects a single entry-point file:
 *   `resources/boost/guidelines/core.blade.php`.
 * - We want to author guidelines as multiple `*.md` files.
 *
 * Usage:
 *   php scripts/build-boost-guidelines.php
 *
 * Options:
 *   --src=...     Source directory (default: resources/guidelines)
 *   --out=...     Output file (default: resources/boost/guidelines/core.blade.php)
 *   --index=...   Optional index file (default: <src>/_index.txt)
 *   --check       Exit non-zero if output would change (CI-friendly)
 *   --dry-run     Print a summary, do not write the output
 *   --no-interaction  Use plain output
 *
 * Index file format (one path per line, relative to <src>):
 *   # comments are allowed
 *   _core/core.md
 *   laravel/core.md
 *   laravel/macros.md
 *   nuxt-ui/core.md
 */

final class BuildBoostGuidelines
{
    private readonly Filesystem $files;
    private readonly bool $interactive;

    public function __construct(private readonly array $argv)
    {
        $this->files = new Filesystem();
        $this->interactive = !in_array('--no-interaction', $argv, true) && stream_isatty(STDIN) && stream_isatty(STDOUT);
    }

    public function run(): int
    {
        $opts = $this->parseOpts();

        try {
            $src = $this->path($opts['src'] ?? null, dirname(__DIR__) . '/resources/guidelines');
            $out = $this->path($opts['out'] ?? null, dirname(__DIR__) . '/resources/boost/guidelines/core.blade.php');
            $index = $this->path($opts['index'] ?? null, "$src/_index.txt");

            if (!$this->files->isDirectory($src)) {
                throw new RuntimeException("Source directory not found: $src");
            }
            if (isset($opts['index']) && !$this->files->isFile($index)) {
                throw new RuntimeException("Source index not found: $index");
            }

            $sources = $this->resolveMarkdownFiles($src, $index);
            if ($sources === []) {
                throw new RuntimeException("No Markdown sources found in $src");
            }
            $compiled = $this->compile($src, $sources);
            try {
                $existing = $this->files->isFile($out) ? @$this->files->get($out) : null;
            } catch (FileNotFoundException) {
                $existing = false;
            }
            if ($existing === false) {
                throw new RuntimeException("Cannot read output: $out");
            }
        } catch (RuntimeException $e) {
            $this->report($e->getMessage(), failure: true);

            return 2;
        }

        if ($existing !== null && $this->normalizeNewlines($existing) === $compiled) {
            $this->report("Up to date: $out");

            return 0;
        }
        if (isset($opts['check'])) {
            $this->report("Output is stale: $out", failure: true);

            return 1;
        }
        if (isset($opts['dry-run'])) {
            $this->report("Would write: $out (" . count($sources) . ' sources)');

            return 0;
        }

        $outDir = dirname($out);
        if (
            !$this->files->isDirectory($outDir)
            && !$this->files->makeDirectory(path: $outDir, mode: 0777, recursive: true, force: true)
            && !$this->files->isDirectory($outDir)
        ) {
            $this->report("Cannot create output directory: $outDir", failure: true);

            return 2;
        }

        if (@$this->files->put($out, $compiled) !== strlen($compiled)) {
            $this->report("Cannot write output: $out", failure: true);

            return 2;
        }

        $this->report("Wrote: $out");

        return 0;
    }

    private function report(string $message, bool $failure = false): void
    {
        if (!$this->interactive) {
            fwrite($failure ? STDERR : STDOUT, "$message\n");

            return;
        }
        if ($failure) {
            Prompt::setOutput(new ConsoleOutput()->getErrorOutput());
            error($message);

            return;
        }

        info($message);
    }

    /**
     * @return array<string, bool|string>
     */
    private function parseOpts(): array
    {
        // Minimal getopt implementation supporting --key=value and flags.
        $out = [];
        foreach ($this->argv as $arg) {
            if (!str_starts_with($arg, '--')) {
                continue;
            }
            $arg = substr($arg, 2);
            if ($arg === '') {
                continue;
            }
            if (!str_contains($arg, '=')) {
                $out[$arg] = true;
                continue;
            }
            [$k, $v] = explode('=', $arg, 2);
            $out[$k] = $v;
        }
        return $out;
    }

    private function path(string|bool|null $option, string $default): string
    {
        if ($option === true) {
            throw new RuntimeException("Expected a path for $default");
        }
        $path = $option ?: $default;

        if (str_starts_with($path, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $path)) {
            return $path;
        }

        return dirname(__DIR__) . "/$path";
    }

    /**
     * @param array<int, string> $mdFiles Relative paths (from $src) using `/`.
     */
    private function compile(string $src, array $mdFiles): string
    {
        $chunks = [];
        $conditions = [
            'laravel/macros.md' => '$assist->hasPackage(\'pepperfm/macros-for-laravel\')',
            'nuxt-ui/core.md' => '$assist->hasPackage(\'@nuxt/ui\')',
        ];
        $scopes = [
            'laravel/macros.md' => [
                '*.php', '**/*.php',
            ],
            'nuxt-ui/core.md' => [
                '*.vue', '**/*.vue',
                '*.js', '**/*.js', '*.ts', '**/*.ts',
                '*.mjs', '**/*.mjs', '*.mts', '**/*.mts',
                '*.cjs', '**/*.cjs', '*.cts', '**/*.cts',
                '*.jsx', '**/*.jsx', '*.tsx', '**/*.tsx',
                'package.json', '**/package.json',
                'bun.lock', '**/bun.lock', 'bun.lockb', '**/bun.lockb',
                'package-lock.json', '**/package-lock.json', 'npm-shrinkwrap.json', '**/npm-shrinkwrap.json',
                'pnpm-lock.yaml', '**/pnpm-lock.yaml', 'yarn.lock', '**/yarn.lock',
                '*.blade.php', '**/*.blade.php',
                'bootstrap/app.php', 'bootstrap/providers.php', '**/[Cc]onfig/inertia.php',
                '**/[Hh][Tt][Tt][Pp]/**/*.php', '**/[Pp]roviders/**/*.php', '**/[Rr]outes/**/*.php',
            ],
        ];
        $hasInlineSection = false;

        foreach ($mdFiles as $relPath) {
            $path = "$src/$relPath";
            try {
                $content = @$this->files->get($path);
            } catch (FileNotFoundException) {
                $content = false;
            }
            if ($content === false) {
                throw new RuntimeException("Cannot read source: $path");
            }

            $content = rtrim($this->normalizeNewlines($content));
            if (str_contains($content, '@endverbatim')) {
                throw new RuntimeException("$relPath contains an unsafe @endverbatim directive");
            }

            $section = "<!-- BEGIN: $relPath -->\n\n$content\n\n<!-- END: $relPath -->";
            $chunk = "@verbatim\n$section\n@endverbatim";
            $paths = $scopes[$relPath] ?? [];
            if ($paths !== []) {
                // Keep spacing and source markers inside the block so extraction leaves no separators behind.
                $paths = implode("', '", $paths);
                $chunk = "@scoped(['$paths'])\n\n$chunk\n@endscoped";
            } else {
                if ($hasInlineSection) {
                    $chunk = "@verbatim\n\n---\n\n$section\n@endverbatim";
                }
                $hasInlineSection = true;
            }

            $condition = $conditions[$relPath] ?? null;
            if ($condition !== null) {
                $chunk = "@if($condition)\n$chunk\n@endif";
            }
            $chunks[] = $chunk;
        }

        $body = implode("\n", $chunks);

        // Stable checksum so the generated file only changes when content changes.
        $checksum = sha1($body);

        $header = implode("\n", [
            '{{-- AUTO-GENERATED FILE. DO NOT EDIT DIRECTLY. --}}',
            '{{-- This file is generated from markdown sources in resources/guidelines/**/*.md --}}',
            '{{-- Run: php scripts/build-boost-guidelines.php --}}',
            "{{-- Checksum: $checksum --}}",
            '',
        ]);

        $out = $header . $body . "\n";

        return $this->normalizeNewlines($out);
    }

    /**
     * @return array<int, string> Relative paths (from $src) using `/`.
     */
    private function resolveMarkdownFiles(string $src, string $indexFile): array
    {
        if ($this->files->isFile($indexFile)) {
            return $this->readIndex($indexFile);
        }

        $paths = [];
        // Keep hidden Markdown and skip traversal through directory symlinks.
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            $name = strtolower($file->getFilename());
            if ($name === 'readme.md' || !$file->isFile() || !str_ends_with($name, '.md')) {
                continue;
            }

            $paths[] = str_replace('\\', '/', $files->getSubIterator()->getSubPathname());
        }

        // Put _core first, then sort each folder with core.md before other sources.
        $sortKey = static function (string $path): array {
            [$folder] = explode('/', $path, 2);
            $name = basename($path);

            return [$folder !== '_core', $folder, $name !== 'core.md', $name, $path];
        };
        usort($paths, static fn(string $left, string $right): int => $sortKey($left) <=> $sortKey($right));

        return $paths;
    }

    /**
     * @return array<int, string>
     */
    private function readIndex(string $indexFile): array
    {
        $lines = @file($indexFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new RuntimeException("Cannot read source index: $indexFile");
        }

        $out = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $line = str_replace('\\', '/', $line);
            if (isset($out[$line])) {
                throw new RuntimeException("Duplicate source in index: $line");
            }
            $out[$line] = true;
        }

        return array_keys($out);
    }

    private function normalizeNewlines(string $source): string
    {
        return str_replace(["\r\n", "\r"], "\n", $source);
    }
}

exit(new BuildBoostGuidelines(array_slice($_SERVER['argv'], 1))->run());
