<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

/** @return array{name: string, description: string} */
function skillMetadata(string $markdown): array
{
    expect(preg_match('/\A---\h*\R(.*?)\R---\h*(?:\R|$)/s', $markdown, $matches))->toBe(1);

    $metadata = Yaml::parse($matches[1]);
    expect($metadata)->toBeArray()->toHaveKeys(['name', 'description'])
        ->and($metadata['name'])->toMatch('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')
        ->and($metadata['description'])->toBeString()
        ->and(trim($metadata['description']))->not->toBe('');

    return $metadata;
}

function expectMarkdownLinks(Filesystem $files, string $path): void
{
    $markdown = $files->get($path);
    preg_match_all('~\]\(([^ )]+\.md)(?:#([^ )]+))?\)~', $markdown, $links, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

    foreach ($links as [, $file, $anchor]) {
        if (preg_match('~^(https?:)?//~i', $file) === 1) {
            continue;
        }

        $target = dirname($path) . '/' . rawurldecode($file);
        expect($target)->toBeFile("$path links to $file");
        if ($anchor !== null) {
            preg_match_all('/^#{1,6}\h+(.+)$/m', $files->get($target), $headings);
            $anchors = array_map(
                static fn(string $title): string => str_replace(' ', '-', preg_replace('/[^\pL\pN _-]/u', '', mb_strtolower(trim($title)))),
                $headings[1],
            );
            expect($anchors)->toContain(rawurldecode($anchor));
        }
    }
}
