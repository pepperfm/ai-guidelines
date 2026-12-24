<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Component;
use Illuminate\View\ViewServiceProvider;
use Laravel\Boost\Install\Agents\Codex;
use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Install\SkillWriter;
use Laravel\Boost\Support\RenderFailures;
use Laravel\Boost\Support\SkillParseFailures;
use Laravel\Roster\ProjectManager;

check(class_exists(GuidelineComposer::class), 'The specified autoloader does not provide Laravel Boost');
$version = InstalledVersions::getPrettyVersion('laravel/boost');

function bootBoostFixture(string $base, bool $excludeQueue = false): Application
{
    chdir($base);
    $app = new Application($base);
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($app);
    Component::forgetFactory();
    Component::flushCache();
    $app->instance('config', new Repository([
        'view' => ['paths' => [], 'compiled' => "$base/cache"],
        'boost' => ['skills' => ['exclude' => $excludeQueue ? ['laravel-queues'] : []]],
    ]));
    $app->singleton(RenderFailures::class);
    $app->singleton(SkillParseFailures::class);
    $app->register(FilesystemServiceProvider::class);
    $app->register(ViewServiceProvider::class);

    return $app;
}

function createBoostFixture(string $base, string $package, bool $withDependencies): void
{
    if (!mkdir("$base/vendor/pepperfm", 0777, true) && !is_dir("$base/vendor/pepperfm")) {
        throw new \RuntimeException(sprintf('Directory "%s" was not created', "$base/vendor/pepperfm"));
    }
    if (!mkdir("$base/cache") && !is_dir("$base/cache")) {
        throw new \RuntimeException(sprintf('Directory "%s" was not created', "$base/cache"));
    }
    symlink($package, "$base/vendor/pepperfm/ai-guidelines");
    $required = ['pepperfm/ai-guidelines' => 'dev-fixture'];
    if ($withDependencies) {
        $required += ['spatie/laravel-data' => '4.0.0'];
        file_put_contents("$base/package.json", '{"dependencies":{"@nuxt/ui":"4.3.0"}}');
    }
    $packages = [];
    foreach ($required as $name => $packageVersion) {
        $packages[] = ['name' => $name, 'version' => $packageVersion];
    }
    file_put_contents("$base/composer.json", json_encode(['name' => 'example/fixture', 'require' => $required]));
    file_put_contents("$base/composer.lock", json_encode(['packages' => $packages, 'packages-dev' => []]));
}

function verifyBoostGuidelines(Application $app, string $base, bool $nuxt, bool $macros = false): void
{
    $composer = $app->make(GuidelineComposer::class);
    $composed = $composer->compose();
    file_put_contents("$base/AGENTS.md", $composed);
    $rendered = $composer->guidelines()->get('pepperfm/ai-guidelines/core')['content'] ?? '';
    $failures = $app->make(RenderFailures::class)->paths();
    check($failures === [], 'Boost recorded Blade render failures: ' . implode(', ', $failures));
    $agents = file_get_contents("$base/AGENTS.md");
    foreach (['_core/core.md', 'laravel/core.md'] as $name) {
        check(substr_count($agents, "<!-- BEGIN: $name -->") === 1, "Missing or duplicated Boost section: $name");
    }
    check(substr_count($agents, '<!-- BEGIN: nuxt-ui/core.md -->') === (int) $nuxt, 'Unexpected Nuxt section');
    check(substr_count($rendered, '<!-- BEGIN: laravel/macros.md -->') === (int) $macros, 'Unexpected Macros section');
    check(str_contains($rendered, '`laravel-array-macros`') === $macros, 'Unexpected Macros routing');
    check(!$macros || str_contains($rendered, 'в vendor'), 'Missing Macros vendor fallback');
    foreach (['@verbatim', '@endif'] as $unwanted) {
        check(!str_contains($rendered, $unwanted), "Unexpected rendered output: $unwanted");
    }
    check(!str_ends_with(rtrim($rendered), '---'), 'Orphan separator in rendered output');
    printf("Boost %s, Nuxt %s, Macros %s: %d bytes, %d lines rendered\n", InstalledVersions::getPrettyVersion('laravel/boost'), $nuxt ? 'yes' : 'no', $macros ? 'yes' : 'no', strlen($rendered), substr_count($rendered . "\n", "\n"));
    if (strlen($rendered) > 4608) {
        fwrite(STDERR, "WARN Rendered shared guidance exceeds 4.5 KiB.\n");
    }
}

$originalCwd = getcwd();
try {
    foreach ([false, true] as $dependencies) {
        $base = $fixture . '/boost-' . (int) $dependencies;
        createBoostFixture($base, $root, $dependencies);
        $app = bootBoostFixture($base);
        verifyBoostGuidelines($app, $base, $dependencies);
        $project = $app->make(ProjectManager::class);
        check($project->js()->uses('@nuxt/ui') === $dependencies, 'Nuxt fixture scan mismatch');
        check(!$project->php()->uses('pepperfm/macros-for-laravel'), 'Unexpected Macros package in base fixture');
        check($project->php()->uses('spatie/laravel-data') === $dependencies, 'Data fixture scan mismatch');
        $skills = (new SkillComposer($project))->skills();
        $packaged = $skills->filter(static fn ($skill): bool => $skill->package === 'pepperfm/ai-guidelines');
        $ids = $packaged->keys()->sort()->values()->all();
        $expectedIds = ['laravel-php-style', 'laravel-queues', 'laravel-sail-and-tests'];
        if ($dependencies) {
            $expectedIds[] = 'spatie-laravel-data';
        }
        check($ids === $expectedIds, 'Wrong Boost skill discovery');
        check($app->make(SkillParseFailures::class)->all() === [], 'Boost recorded frontmatter errors');
        $writer = new SkillWriter($app->make(Codex::class));
        $target = "$base/.agents/skills";
        mkdir("$target/plan", 0777, true);
        file_put_contents("$target/plan/SKILL.md", 'Untracked custom plan');
        mkdir("$target/review");
        file_put_contents("$target/review/SKILL.md", 'Verified managed old copy');
        $results = $writer->sync($packaged, ['review']);
        check(!in_array(SkillWriter::FAILED, $results, true), 'Boost skill install failed');
        check(!file_exists("$target/review") && file_get_contents("$target/plan/SKILL.md") === 'Untracked custom plan', 'Unsafe stale-skill cleanup');
        foreach ($ids as $name) {
            $path = "$target/$name/SKILL.md";
            check(skillMetadata(file_get_contents($path))['name'] === $name, "Boost installed wrong skill: $name");
            checkLinks($path, file_get_contents($path));
        }
        $spatieTarget = "$target/spatie-laravel-data/SKILL.md";
        check(is_file($spatieTarget) === $dependencies, 'Spatie preferences must only be published with Spatie installed');
        if ($dependencies) {
            $spatieContent = file_get_contents($spatieTarget);
            check(!str_contains($spatieContent, '@if(') && str_contains($spatieContent, 'laravel-data-development'), 'Invalid rendered Spatie preferences');
        }
        $results = $writer->sync($packaged, $ids);
        check(!in_array(SkillWriter::FAILED, $results, true) && is_file("$target/plan/SKILL.md"), 'Boost repeat sync failed');
    }

    foreach ([false, true] as $local) {
        foreach ([false, true] as $exclude) {
            $base = $fixture . '/queue-' . (int) $local . '-' . (int) $exclude;
            createBoostFixture($base, $root, false);
            $canonical = "$base/.ai/skills/laravel-queues";
            if ($local) {
                mkdir($canonical, 0777, true);
                file_put_contents("$canonical/SKILL.md", "---\nname: laravel-queues\ndescription: Local queue contract\n---\nLocal queue policy\n");
            }
            $app = bootBoostFixture($base, $exclude);
            $skills = new SkillComposer($app->make(ProjectManager::class))->skills();
            $selected = $skills->get('laravel-queues');
            if (!$local && $exclude) {
                check($selected === null, 'Excluded package queue skill was discovered');
                continue;
            }
            $expected = $local ? $canonical : "$root/resources/boost/skills/laravel-queues";
            check($selected !== null && realpath($selected->path) === $expected, 'Wrong queue skill source');
            $writer = new SkillWriter($app->make(Codex::class));
            check($writer->write($selected) !== SkillWriter::FAILED, 'Failed to install selected queue skill');
            $target = "$base/.agents/skills/laravel-queues";
            $body = file_get_contents("$target/SKILL.md");
            check($local === str_contains($body, 'Local queue policy'), 'Queue skill override not preserved');
            if (!$local) {
                check(is_file("$target/references/testing.md"), 'Queue skill lost its references');
            }
        }
    }

    $broken = $fixture . '/broken-package';
    $guidelines = "$broken/resources/boost/guidelines";
    if (!mkdir($guidelines, 0777, true) && !is_dir($guidelines)) {
        throw new \RuntimeException(sprintf('Directory "%s" was not created', $guidelines));
    }
    file_put_contents("$guidelines/core.blade.php", '@php throw new \RuntimeException("Fixture failure"); @endphp');
    $base = $fixture . '/broken';
    createBoostFixture($base, $broken, false);
    $app = bootBoostFixture($base);
    $composed = $app->make(GuidelineComposer::class)->compose();
    check($app->make(RenderFailures::class)->failedFor("$guidelines/core.blade.php"), 'Broken Blade was not recorded');
    check(!str_contains($composed, '<!-- BEGIN: _core/core.md -->'), 'Broken fixture rendered the package block');
    echo "Boost $version integration fixtures passed.\n";
} finally {
    chdir($originalCwd);
}
