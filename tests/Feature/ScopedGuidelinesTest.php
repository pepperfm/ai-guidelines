<?php

declare(strict_types=1);

use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\MarkdownFormatter;
use Laravel\Boost\Install\RuleComposer;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Rules\RuleFrontmatter;
use Laravel\Boost\Rules\RuleRepository;
use Laravel\Boost\Support\RenderFailures;
use Laravel\Roster\ProjectManager;
use Symfony\Component\Finder\Glob;
use Tests\Support\ProjectFixture;

beforeEach(function (): void {
    $this->project = new ProjectFixture();
    $this->selection = new GuidelineConfig();
    $this->selection->aiGuidelines = ['pepperfm/ai-guidelines'];
    $this->key = 'pepperfm/ai-guidelines/core';

    $files = $this->project->files;
    $this->sourceSection = static function (string $source) use ($files): string {
        $markdown = $files->get(ProjectFixture::REPOSITORY . "/resources/guidelines/$source");

        return "<!-- BEGIN: $source -->\n\n" . trim($markdown) . "\n\n<!-- END: $source -->";
    };
});

afterEach(function (): void {
    $this->project->cleanup();
});

test('delivers the exact applicable Markdown with and without scoped extraction', function (bool $macros, bool $nuxt): void {
    $this->project->installPackages($macros ? ['pepperfm/macros-for-laravel' => '*'] : []);
    if ($nuxt) {
        $this->project->writeJson('package.json', ['dependencies' => ['@nuxt/ui' => 'latest']]);
    }

    $app = $this->project->bootBoost();
    $section = $this->sourceSection;
    $alwaysOn = $section('_core/core.md') . "\n\n---\n\n" . $section('laravel/core.md');
    $optional = array_keys(array_filter(['laravel/macros.md' => $macros, 'nuxt-ui/core.md' => $nuxt]));
    $optionalSections = array_map($section, $optional);
    $expectedInline = implode("\n\n", [$alwaysOn, ...$optionalSections]);

    // Both switches must be on for extraction. Reuse the installed packages across the three modes.
    foreach ([[true, false], [false, true], [true, true]] as [$rulesEnabled, $scopedEnabled]) {
        $app['config']->set('boost.rules.enabled', $rulesEnabled);
        $app['config']->set('boost.rules.scoped_guidelines', $scopedEnabled);
        $composer = $app->make(GuidelineComposer::class)->config($this->selection);
        $inline = $composer->guidelines()->get($this->key)['content'];
        $expected = $rulesEnabled && $scopedEnabled ? $alwaysOn : $expectedInline;

        expect($inline)->not->toMatch('/@(?:end)?(?:scoped|verbatim|if)\b/')
            ->and(MarkdownFormatter::format($inline))->toBe($expected)
            ->and($app->make(RenderFailures::class)->paths())->toBeEmpty();
    }

    $composer = $app->make(GuidelineComposer::class)->config($this->selection);
    $rules = new RuleComposer($composer)->rules()->filter(
        fn(array $rule, string $key): bool => str_starts_with($key, $this->key . '#')
    );
    expect($rules->pluck('content')->all())->toBe($optionalSections);

    $manager = $app->make(ProjectManager::class);
    $selected = clone $this->selection;
    $selected->aiGuidelines[] = 'pepperfm/macros-for-laravel';
    expect(new SkillComposer($manager, $this->selection)->skills()->all())->not->toHaveKey('laravel-array-macros')
        ->and(new SkillComposer($manager, $selected)->skills()->has('laravel-array-macros'))->toBe($macros);

    $selection = new GuidelineConfig();
    $selection->aiGuidelines = [];
    $composer = $app->make(GuidelineComposer::class)->config($selection);
    expect($composer->guidelines()->all())->not->toHaveKey($this->key)
        ->and(new RuleComposer($composer)->rules()->keys()->all())
        ->each(fn($key) => $key->not->toStartWith($this->key . '#'));

    $app['config']->set('boost.guidelines.exclude', [$this->key]);
    $composer = $app->make(GuidelineComposer::class)->config($this->selection);
    expect($composer->guidelines()->all())->not->toHaveKey($this->key)
        ->and(new RuleComposer($composer)->rules()->keys()->all())
        ->each(fn($key) => $key->not->toStartWith($this->key . '#'));
})->with([
    'neither package' => [false, false],
    'Macros only' => [true, false],
    'Nuxt UI only' => [false, true],
    'both packages' => [true, true],
]);

test('syncs scoped rule files and the index, then restores inline rules on opt-out', function (): void {
    $this->project->installPackages(['pepperfm/macros-for-laravel' => '*']);
    $this->project->writeJson('package.json', ['dependencies' => ['@nuxt/ui' => 'latest']]);
    $app = $this->project->bootBoost();
    $app['config']->set('boost.rules.scoped_guidelines', true);
    $composer = $app->make(GuidelineComposer::class)->config($this->selection);
    $ruleDirectory = $this->project->path . '/.ai/rules';
    $files = $this->project->files;
    $repository = new RuleRepository($ruleDirectory);
    $local = $repository->write('src/Reports/**/*.php', 'Local report conventions', 'Preserve report identifiers.');
    $localContents = $files->get($local);
    $index = "$ruleDirectory/index.md";
    $localIndex = $files->get($index);

    // Boost may also publish framework rules. Read the shared blocks by their package key.
    $ruleComposer = new RuleComposer($composer);
    $shared = $ruleComposer->rules()->filter(fn(array $rule, string $key): bool => str_starts_with($key, $this->key . '#'));
    $managed = $ruleComposer->composeManaged();
    $paths = $repository->syncManaged($managed);
    $snapshot = array_map($files->get(...), $paths);
    $scopedIndex = $files->get($index);

    expect($files->get($local))->toBe($localContents)
        ->and($scopedIndex)->toContain('src/Reports/**/*.php', '.ai/rules/' . basename($local))
        ->and($composer->guidelines()->get($this->key)['content'])->toContain(
            '.ai/rules/index.md',
            'Перед планом, правкой и review',
            'включая будущие файлы',
            'по теме задачи'
        );

    foreach ($shared as $rule) {
        $matching = array_values(array_filter($paths, static function (string $path) use ($files, $rule): bool {
            return str_contains(RuleFrontmatter::parse($files->get($path))['body'], $rule['content']);
        }));
        expect($matching)->toHaveCount(1);
        [$path] = $matching;
        $parsed = RuleFrontmatter::parse($files->get($path));
        $indexed = $repository->relativePath($path);

        expect($parsed['paths'])->toEqualCanonicalizing($rule['paths'])
            ->and($scopedIndex)->toContain('| ' . implode(', ', $parsed['paths']) . " | $indexed |")
            ->and($indexed)->toStartWith('.ai/rules/boost/');
    }

    expect($repository->syncManaged($managed))->toBe($paths)
        ->and(array_map($files->get(...), $paths))->toBe($snapshot)
        ->and($files->get($index))->toBe($scopedIndex)
        ->and($files->get($local))->toBe($localContents);

    $app['config']->set('boost.rules.scoped_guidelines', false);
    expect($repository->clearManaged())->toBeTrue()
        ->and($files->isDirectory("$ruleDirectory/boost"))->toBeFalse()
        ->and($files->get($index))->toBe($localIndex)
        ->and($files->get($local))->toBe($localContents);

    $inline = $app->make(GuidelineComposer::class)->config($this->selection)->guidelines()->get($this->key)['content'];
    $section = $this->sourceSection;
    expect($inline)->toContain($section('laravel/macros.md'), $section('nuxt-ui/core.md'));
});

test('matches representative files for each scoped rule', function (string $source, array $matching, array $excluded): void {
    $this->project->installPackages(['pepperfm/macros-for-laravel' => '*']);
    $this->project->writeJson('package.json', ['dependencies' => ['@nuxt/ui' => 'latest']]);
    $app = $this->project->bootBoost();
    $app['config']->set('boost.rules.scoped_guidelines', true);
    $composer = $app->make(GuidelineComposer::class)->config($this->selection);
    $blocks = $composer->resolvedGuidelines()->get($this->key)['scoped'];
    $block = collect($blocks)->sole(static fn(array $block): bool => str_starts_with($block['body'], "<!-- BEGIN: $source -->"));
    $patterns = array_map(static fn(string $glob): string => Glob::toRegex(glob: $glob, strictLeadingDot: false), $block['paths']);
    $matched = array_filter(
        [...$matching, ...$excluded],
        static fn(string $file): bool => array_any($patterns, static fn(string $pattern): bool => preg_match($pattern, $file) === 1)
    );

    expect(array_values($matched))->toBe($matching);
})->with([
    'Macros applies to PHP at any depth' => [
        'laravel/macros.md',
        [
            'helpers.php',
            'app/Models/Document.php',
            'Modules/Example/Data/DocumentData.php',
            'tests/Feature/DocumentTest.php',
            'tools/import/format/Normalize.php',
        ],
        ['app.ts', 'tools/import/format/notes.md'],
    ],
    'Nuxt UI applies to frontend files and integration points' => [
        'nuxt-ui/core.md',
        [
            'App.vue',
            'resources/js/components/forms/Field.vue',
            'resources/js/entry.ts',
            'client/entry.js',
            'vite.config.mjs',
            'packages/example/vite.config.cjs',
            'package.json',
            'packages/example/package.json',
            'bun.lock',
            'package-lock.json',
            'pnpm-lock.yaml',
            'packages/example/yarn.lock',
            'resources/views/app.blade.php',
            'bootstrap/app.php',
            'bootstrap/providers.php',
            'config/inertia.php',
            'app/Http/Middleware/HandleInertiaRequests.php',
            'routes/web.php',
            'Modules/Example/HTTP/Controllers/Pages/IndexController.php',
            'modules/Example/Providers/ExampleServiceProvider.php',
            'packages/example/routes/pages.php',
        ],
        ['app/Models/Document.php', 'modules/Example/Services/DocumentService.php', 'tools/import/format/Normalize.php'],
    ],
]);
