<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Laravel\Boost\Install\Agents\Codex;
use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Install\SkillWriter;
use Laravel\Boost\Install\ThirdPartyPackage;
use Laravel\Boost\Support\SkillParseFailures;
use Laravel\Roster\ProjectManager;

function selectedGuidance(array $packages): GuidelineConfig
{
    $config = new GuidelineConfig();
    $config->aiGuidelines = $packages;

    return $config;
}

function installDtoFixture(string $base, string $ssd, string $guidelines, string $dependency): void
{
    if (!mkdir($concurrentDirectory = $base . '/cache', 0777, true) && !is_dir($concurrentDirectory)) {
        throw new \RuntimeException(sprintf('Directory "%s" was not created', $concurrentDirectory));
    }
    $repositories = [
        ['type' => 'path', 'url' => $ssd, 'options' => ['versions' => ['pepperfm/ssd-for-laravel' => '1.2.0']]],
        ['type' => 'path', 'url' => $guidelines, 'options' => ['versions' => ['pepperfm/ai-guidelines' => 'dev-fixture']]],
    ];
    $required = ['pepperfm/ai-guidelines' => 'dev-fixture'];
    if ($dependency === 'direct') {
        $required['pepperfm/ssd-for-laravel'] = '1.2.0';
    }
    if ($dependency === 'indirect') {
        if (!mkdir($concurrentDirectory = $base . '/bridge') && !is_dir($concurrentDirectory)) {
            throw new \RuntimeException(sprintf('Directory "%s" was not created', $concurrentDirectory));
        }
        file_put_contents($base . '/bridge/composer.json', '{"name":"fixture/bridge","version":"1.0.0","require":{"pepperfm/ssd-for-laravel":"1.2.0"}}');
        $repositories[] = ['type' => 'path', 'url' => $base . '/bridge'];
        $required['fixture/bridge'] = '1.0.0';
    }
    // Reuse the already installed CLI dependencies as local Composer sources.
    $runtime = require $guidelines . '/vendor/composer/installed.php';
    foreach ($runtime['versions'] as $name => $package) {
        if ($name === 'pepperfm/ai-guidelines' || !isset($package['install_path'])) {
            continue;
        }
        $repositories[] = [
            'type' => 'path',
            'url' => realpath($package['install_path']),
            'options' => ['versions' => [$name => $package['pretty_version']]],
        ];
    }
    $repositories[] = ['packagist.org' => false];
    file_put_contents($base . '/composer.json', json_encode([
        'name' => 'fixture/dto-delivery',
        'require' => $required,
        'repositories' => $repositories,
    ], JSON_THROW_ON_ERROR));
    [$status, $output] = run(['update', '--no-plugins', '--no-scripts', '--no-interaction', '--no-audit', '--no-progress'], $base, 'composer');
    check($status === 0, $output);
    check(is_file($base . '/vendor/composer/installed.php'), 'Composer did not install the fixture');
}

function dtoSkills(Application $app, array $selected): Collection
{
    $project = $app->make(ProjectManager::class);

    return new SkillComposer($project, selectedGuidance($selected))->skills();
}

$ssd = realpath($ssdCheckout);
check($ssd !== false && is_file($ssd . '/resources/boost/skills/ssd-for-laravel/SKILL.md'), 'Expected an SSD checkout with the packaged skill');
$originalCwd = getcwd();
try {
    $selected = ['pepperfm/ai-guidelines', 'pepperfm/ssd-for-laravel'];
    foreach (['missing', 'indirect', 'direct'] as $dependency) {
        $base = "$fixture/ssd-$dependency";
        installDtoFixture($base, $ssd, $root, $dependency);
        $app = bootBoostFixture($base);
        $project = $app->make(ProjectManager::class);
        $installed = require "$base/vendor/composer/installed.php";
        check(isset($installed['versions']['pepperfm/ssd-for-laravel']) === ($dependency !== 'missing'), 'Unexpected SSD Composer install state');
        $discovered = ThirdPartyPackage::discover($project)->has('pepperfm/ssd-for-laravel');
        check($discovered === ($dependency === 'direct'), 'SSD discovery did not respect direct dependency');
        check(!dtoSkills($app, ['pepperfm/ai-guidelines'])->has('ssd-for-laravel'), 'SSD leaked into skills without opt-in');
        $skills = dtoSkills($app, $selected);
        check($skills->has('ssd-for-laravel') === $discovered, 'Wrong SSD selection result');
        check(!$skills->has('spatie-laravel-data'), 'Spatie preferences leaked into a fixture without Spatie');
        if (!$discovered) {
            continue;
        }

        $packageSkill = $skills->get('ssd-for-laravel');
        check($packageSkill->package === 'pepperfm/ssd-for-laravel', 'Wrong source package for SSD');
        $body = file_get_contents($packageSkill->path . '/SKILL.md');
        check(skillMetadata($body)['name'] === basename($packageSkill->path), 'Invalid SSD skill entrypoint');
        if (strlen($body) > 3072) {
            fwrite(STDERR, "WARN SSD skill entrypoint exceeds 3 KiB.\n");
        }
        checkLinks($packageSkill->path . '/SKILL.md', $body);
        $references = glob($packageSkill->path . '/references/*.md');
        check(
            array_map(basename(...), $references) === ['collections-and-enums.md', 'creation-and-mapping.md', 'eloquent-persistence.md'],
            'Unexpected SSD references'
        );
        foreach ($references as $reference) {
            checkLinks($reference, file_get_contents($reference));
        }
        check(count($app->make(SkillParseFailures::class)->all()) === 0, 'Invalid Boost skill metadata');
        check(!ThirdPartyPackage::discover($project)->get('pepperfm/ssd-for-laravel')->hasGuidelines, 'SSD added always-on guidance');

        $agent = $app->make(Codex::class);
        $target = "$base/" . $agent->skillsPath();
        if (!mkdir("$target/keep-local", 0777, true) && !is_dir("$target/keep-local")) {
            throw new \RuntimeException(sprintf('Directory "%s" was not created', "$target/keep-local"));
        }
        file_put_contents("$target/keep-local/SKILL.md", 'Unrelated local skill');
        $writer = new SkillWriter($agent);
        $selection = $skills->only(['ssd-for-laravel']);
        foreach ([[], ['ssd-for-laravel']] as $tracked) {
            check(!in_array(SkillWriter::FAILED, $writer->sync($selection, $tracked), true), 'SSD sync failed');
            $path = "$target/ssd-for-laravel/SKILL.md";
            check(skillMetadata(file_get_contents($path))['name'] === 'ssd-for-laravel', 'Wrong installed SSD skill');
            checkLinks($path, file_get_contents($path));
            $fingerprint = [hash_file('sha256', $path)];
            foreach ($references as $reference) {
                $installedReference = "$target/ssd-for-laravel/references/" . basename($reference);
                check(is_file($installedReference), 'SSD sync omitted a reference');
                $fingerprint[] = hash_file('sha256', $installedReference);
            }
            check($tracked === [] || $fingerprint === $previousFingerprint, 'SSD sync is not idempotent');
            $previousFingerprint = $fingerprint;
        }
        check(file_get_contents("$target/keep-local/SKILL.md") === 'Unrelated local skill', 'SSD sync changed an unrelated skill');

        // The installer can remove an edited destination solely because its ID was tracked.
        file_put_contents("$target/ssd-for-laravel/local.md", 'User addition');
        $app['config']->set('boost.skills.exclude', ['ssd-for-laravel']);
        $app['config']->set('boost.guidelines.exclude', ['pepperfm/ai-guidelines/core']);
        $excluded = dtoSkills($app, $selected)->only(['ssd-for-laravel']);
        check($excluded->isEmpty(), 'Package exclusion did not remove the SSD selection');
        $guidelines = $app->make(GuidelineComposer::class)->config(selectedGuidance($selected))->guidelines();
        check(!$guidelines->has('pepperfm/ai-guidelines/core'), 'Package guideline exclusion did not work');
        $writer->sync($excluded);
        check(is_file("$target/ssd-for-laravel/local.md"), 'Untracked edited destination disappeared');
        $writer->sync($excluded, ['ssd-for-laravel']);
        check(!file_exists("$target/ssd-for-laravel"), 'Tracked cleanup behavior changed, reassess upgrade instructions');

        $override = "$base/.ai/skills/ssd-for-laravel";
        if (!mkdir($override, 0777, true) && !is_dir($override)) {
            throw new \RuntimeException(sprintf('Directory "%s" was not created', $override));
        }
        file_put_contents("$override/SKILL.md", "---\nname: ssd-for-laravel\ndescription: Local SSD convention\n---\nLocal DTO contract\n");
        $local = dtoSkills($app, $selected)->only(['ssd-for-laravel']);
        check($local->get('ssd-for-laravel')?->path === $override, 'Local override did not survive package exclusion');
        check(!in_array(SkillWriter::FAILED, $writer->sync($local), true), 'Local SSD sync failed');
        check(str_contains(file_get_contents("$target/ssd-for-laravel/SKILL.md"), 'Local DTO contract'), 'Wrong override installed');

        // Supply the installed Spatie package with its real version to Roster in the isolated scan.
        if (InstalledVersions::isInstalled('spatie/laravel-data')) {
            $spatie = InstalledVersions::getInstallPath('spatie/laravel-data');
            $spatieVersion = InstalledVersions::getPrettyVersion('spatie/laravel-data');
            if (!mkdir("$base/vendor/spatie") && !is_dir("$base/vendor/spatie")) {
                throw new \RuntimeException(sprintf('Directory "%s" was not created', "$base/vendor/spatie"));
            }
            symlink($spatie, "$base/vendor/spatie/laravel-data");
            $manifest = json_decode(file_get_contents("$base/composer.json"), true, flags: JSON_THROW_ON_ERROR);
            $manifest['require']['spatie/laravel-data'] = $spatieVersion;
            file_put_contents("$base/composer.json", json_encode($manifest, JSON_THROW_ON_ERROR));
            $lock = json_decode(file_get_contents("$base/composer.lock"), true, flags: JSON_THROW_ON_ERROR);
            $lock['packages'][] = ['name' => 'spatie/laravel-data', 'version' => $spatieVersion];
            file_put_contents("$base/composer.lock", json_encode($lock, JSON_THROW_ON_ERROR));
            $app = bootBoostFixture($base);
            $project = $app->make(ProjectManager::class);
            check($project->php()->uses('pepperfm/ssd-for-laravel') && $project->php()->uses('spatie/laravel-data'), 'Both DTO libraries must be visible to Roster');
            $both = dtoSkills($app, [...$selected, 'spatie/laravel-data']);
            check($both->has('spatie-laravel-data') && $both->has('ssd-for-laravel'), 'Both relevant skills should be discoverable');
            if (is_file("$spatie/resources/boost/skills/laravel-data-development/SKILL.md")) {
                check($both->has('laravel-data-development'), 'Selected official Spatie skill should be discoverable');
                check($both->get('laravel-data-development')->package === 'spatie/laravel-data', 'Official skill must come from Spatie');
            }
            check($both->get('ssd-for-laravel')->path === $override, 'Local override did not take precedence over the selected package');
            verifyBoostGuidelines($app, $base, false);
        } else {
            fwrite(STDERR, "WARN Both-library fixture skipped: Spatie Data is absent from the supplied vendor.\n");
        }
    }
    echo "SSD Composer-path and Boost fixtures passed.\n";
} finally {
    chdir($originalCwd);
}
