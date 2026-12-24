<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Laravel\Boost\Install\Agents\Codex;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Install\SkillWriter;
use Laravel\Boost\Install\ThirdPartyPackage;
use Laravel\Boost\Support\SkillParseFailures;
use Laravel\Roster\ProjectManager;
use Symfony\Component\Process\Process;

function installMacrosFixture(string $base, string $guidelines, string $macros, string $vendor, string $dependency): void
{
    $files = new Filesystem();
    $files->ensureDirectoryExists("$base/cache");
    $required = ['pepperfm/ai-guidelines' => 'dev-fixture', 'laravel/framework' => '*'];
    $paths = ['pepperfm/ai-guidelines' => $guidelines, 'pepperfm/macros-for-laravel' => $macros];
    if ($dependency === 'direct') {
        $required['pepperfm/macros-for-laravel'] = 'dev-fixture';
    }
    if ($dependency === 'indirect') {
        $files->ensureDirectoryExists("$base/bridge");
        $files->put("$base/bridge/composer.json", '{"name":"fixture/bridge","require":{"pepperfm/macros-for-laravel":"dev-fixture"}}');
        $paths['fixture/bridge'] = "$base/bridge";
        $required['fixture/bridge'] = 'dev-fixture';
    }
    $versions = array_fill_keys(array_keys($paths), 'dev-fixture');
    $installed = require "$vendor/composer/installed.php";
    foreach ($installed['versions'] as $name => $package) {
        if (!isset($paths[$name]) && isset($package['install_path'])) {
            $paths[$name] = realpath($package['install_path']);
            $versions[$name] = $package['pretty_version'];
        }
    }
    $repositories = [];
    foreach ($paths as $name => $path) {
        $repositories[] = ['type' => 'path', 'url' => $path, 'options' => ['versions' => [$name => $versions[$name]]]];
    }
    $repositories[] = ['packagist.org' => false];
    $files->put("$base/composer.json", json_encode([
        'name' => 'fixture/macros-delivery',
        'require' => $required,
        'repositories' => $repositories,
        'minimum-stability' => 'dev',
        'prefer-stable' => true,
    ], JSON_THROW_ON_ERROR));
    $composer = new Process(['composer', '--no-cache', 'update', '--no-plugins', '--no-scripts', '--no-interaction', '--no-audit', '--no-progress'], $base);
    check($composer->run() === 0, $composer->getOutput() . $composer->getErrorOutput());
}

$macros = realpath($macrosCheckout);
$macroPackage = 'pepperfm/macros-for-laravel';
$macroId = 'laravel-array-macros';
$guidelinePackage = 'pepperfm/ai-guidelines';
check($macros !== false && is_file("$macros/resources/boost/skills/$macroId/SKILL.md"), 'Expected a Macros checkout with the packaged skill');
$selected = new GuidelineConfig();
$selected->aiGuidelines = [$guidelinePackage, $macroPackage];
$unselected = new GuidelineConfig();
$unselected->aiGuidelines = [$guidelinePackage];
$originalCwd = getcwd();
try {
    foreach (['missing', 'indirect', 'direct'] as $dependency) {
        $base = "$fixture/macros-$dependency";
        installMacrosFixture($base, $root, $macros, dirname($autoload), $dependency);
        $app = bootBoostFixture($base);
        $project = $app->make(ProjectManager::class);
        $installed = require "$base/vendor/composer/installed.php";
        $present = $dependency !== 'missing';
        check(isset($installed['versions'][$macroPackage]) === $present, 'Wrong Macros Composer install state');
        verifyBoostGuidelines($app, $base, false, $present);

        $package = ThirdPartyPackage::discover($project)->get($macroPackage);
        check(($package !== null) === ($dependency === 'direct'), 'Wrong Macros package discovery');
        $composer = new SkillComposer($project);
        $unselectedSkills = $composer->config($unselected)->skills();
        check(!$unselectedSkills->has($macroId), 'Macros skill was discovered without opt-in');
        $agent = $app->make(Codex::class);
        $target = "$base/" . $agent->skillsPath() . "/$macroId";
        $writer = new SkillWriter($agent);
        $skills = $composer->config($selected)->skills()->only([$macroId]);
        check($skills->has($macroId) === ($package !== null), 'Wrong Macros skill selection');
        check($writer->sync($unselectedSkills->only([$macroId])) === [] && !file_exists($target), 'Macros was published without opt-in');
        if ($present) {
            check(is_file("$base/vendor/$macroPackage/resources/boost/skills/$macroId/SKILL.md"), 'Missing vendor fallback');
            check(is_file("$base/vendor/$macroPackage/README.md"), 'Missing vendor README');
        }
        if ($package === null) {
            continue;
        }

        check($package->hasSkills && !$package->hasGuidelines, 'Macros should publish only skills');
        $packageSkill = $skills->get($macroId);
        check($packageSkill->package === $macroPackage && $skills->count() === 1, 'Expected one Macros skill from the library');
        $path = $packageSkill->path;
        check(realpath($path) === "$macros/resources/boost/skills/$macroId", 'Wrong Macros skill source');
        $entry = file_get_contents("$path/SKILL.md");
        check(skillMetadata($entry)['name'] === $macroId && strlen($entry) <= 3072, 'Invalid Macros skill entry');
        checkLinks("$path/SKILL.md", $entry);
        check($app->make(SkillParseFailures::class)->all() === [], 'Boost recorded Macros frontmatter errors');
        $references = ['references/catalog.md', 'references/configuration.md', 'references/testing.md'];
        check(glob("$path/references/*.md") === array_map(static fn ($ref) => "$path/$ref", $references), 'Unexpected Macros references');
        foreach ($references as $reference) {
            checkLinks("$path/$reference", file_get_contents("$path/$reference"));
        }

        // A retained tracked ID can move from a dangling package link to the new source.
        $files = new Filesystem();
        $files->ensureDirectoryExists(dirname($target));
        $oldSource = "$base/vendor/$guidelinePackage/resources/boost/skills/$macroId";
        check(!file_exists($oldSource) && symlink($oldSource, $target), 'Cannot create old Macros package link');
        check(!in_array(SkillWriter::FAILED, $writer->sync($skills, [$macroId]), true), 'Macros migration sync failed');
        check(!is_link($target) && skillMetadata(file_get_contents("$target/SKILL.md"))['name'] === $macroId, 'Macros sync retained stale package link');
        $hashes = [];
        foreach (['SKILL.md', ...$references] as $file) {
            check(is_file("$target/$file"), "Missing installed Macros file $file");
            $hashes[$file] = hash_file('sha256', "$target/$file");
        }
        checkLinks("$target/SKILL.md", file_get_contents("$target/SKILL.md"));
        check(!in_array(SkillWriter::FAILED, $writer->sync($skills, [$macroId]), true), 'Macros repeat sync failed');
        foreach ($hashes as $file => $hash) {
            check(hash_file('sha256', "$target/$file") === $hash, "Macros sync changed $file on repeat");
        }

        $empty = $composer->config($unselected)->skills()->only([$macroId]);
        file_put_contents("$target/local.md", 'Edited agent copy');
        $writer->sync($empty);
        check(file_get_contents("$target/local.md") === 'Edited agent copy', 'Untracked Macros edit was lost');

        // Preserve the reviewed agent edit in its canonical local source before tracked sync.
        $local = "$base/.ai/skills/$macroId";
        $files->ensureDirectoryExists($local);
        $files->move("$target/local.md", "$local/local.md");
        $files->put("$local/SKILL.md", "---\nname: $macroId\ndescription: Local Macros contract\n---\nLocal strict contract\n");
        foreach ([$selected, $unselected] as $selection) {
            $localSkills = $composer->config($selection)->skills()->only([$macroId]);
            check($localSkills->get($macroId)?->path === $local, 'The same-name local Macros override was ignored');
            check(!in_array(SkillWriter::FAILED, $writer->sync($localSkills, [$macroId]), true), 'Local Macros sync failed');
            check(file_get_contents("$target/local.md") === 'Edited agent copy', 'Local Macros edit was lost');
        }

        // A tracked stale symlink may be unlinked, while its source and unrelated local files survive.
        check($writer->sync(collect(), [$macroId]) === [], 'Tracked Macros cleanup failed');
        check(!is_link($target) && !file_exists($target) && is_file("$local/local.md"), 'Cleanup affected the canonical skill');
        file_put_contents("$base/package.json", '{"dependencies":{"@nuxt/ui":"4.3.0"}}');
        verifyBoostGuidelines(bootBoostFixture($base), $base, true, true);
    }
    echo "Macros Composer-path and Boost fixtures passed.\n";
} finally {
    chdir($originalCwd);
}
