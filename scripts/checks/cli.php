<?php

declare(strict_types=1);

$bin = $root . '/bin/pfm-guidelines';
$cli = $fixture . '/cli';
if (!mkdir($cli) && !is_dir($cli)) {
    throw new \RuntimeException(sprintf('Directory "%s" was not created', $cli));
}
file_put_contents($cli . '/composer.json', '{}');
[$status, $output] = run([$bin, 'list'], $cli);
check($status === 0 && str_contains($output, 'laravel') && str_contains($output, 'nuxt-ui'), $output);

$sync = [$bin, 'sync', '--no-interaction'];
foreach (['copy', 'symlink'] as $mode) {
    foreach (['flat-numbered', 'folders'] as $layout) {
        $tag = "$mode-$layout";
        $target = "$cli/$tag/rules";
        $skills = "$cli/$tag/skills";
        $command = [...$sync, '--presets=laravel,nuxt-ui', "--mode=$mode", "--layout=$layout", "--target=$target", "--skills-target=$skills"];
        [$status, $output] = run($command, $cli);
        check($status === 0, $output);
        $rules = $layout === 'folders'
            ? ['_core/core.md', 'laravel/core.md', 'nuxt-ui/core.md']
            : ['01-core.md', '10-laravel.md', '11-nuxt-ui.md'];
        $sources = ['_core/core.md', 'laravel/core.md', 'nuxt-ui/core.md'];
        foreach ($rules as $index => $path) {
            check(is_link("$target/$path") === ($mode === 'symlink'), "Wrong link mode for $path");
            check(file_get_contents("$target/$path") === file_get_contents("$root/resources/guidelines/{$sources[$index]}"), "Unexpected preset output: $path");
        }

        foreach (['laravel-php-style', 'laravel-sail-and-tests', 'laravel-queues'] as $name) {
            $source = "$root/resources/boost/skills/$name/SKILL.md";
            $destination = "$skills/$name/SKILL.md";
            check(is_file($destination) && is_link($destination) === ($mode === 'symlink'), "Wrong installed skill: $destination");
            check(file_get_contents($destination) === file_get_contents($source), "Unexpected skill output: $destination");
            checkLinks($destination, file_get_contents($destination));
        }
        foreach (['plan', 'review', 'commit', 'spatie-laravel-data', 'laravel-array-macros', 'laravel-commands-and-tests'] as $name) {
            check(!file_exists("$skills/$name"), "Unexpected installed skill: $name");
        }

        file_put_contents("$skills/laravel-queues/local.md", 'custom');
        if ($mode === 'copy') {
            file_put_contents("$skills/laravel-queues/SKILL.md", 'custom body');
        }
        [$status, $output] = run($command, $cli);
        check($status === 0 && str_contains($output, 'already up to date'), $output);
        check(file_get_contents("$skills/laravel-queues/local.md") === 'custom', 'Modified a local skill file');
        if ($mode === 'copy') {
            check(file_get_contents("$skills/laravel-queues/SKILL.md") === 'custom body', 'Overwrote copied local skill');
        }
    }
}

[$status, $output] = run([...$sync, '--presets=nuxt-ui', '--target=nuxt-rules', '--skills-target=nuxt-skills'], $cli);
check($status === 0 && is_file("$cli/nuxt-rules/11-nuxt-ui.md") && !is_file("$cli/nuxt-rules/10-laravel.md"), $output);
check(!is_dir("$cli/nuxt-skills/laravel-array-macros") && !is_dir("$cli/nuxt-skills/laravel-queues"), 'Nuxt enabled a Laravel skill');

$macrosSkill = "$cli/legacy-skills/laravel-array-macros";
check(mkdir("$macrosSkill/references", 0777, true), 'Cannot create legacy Macros fixture');
file_put_contents("$macrosSkill/SKILL.md", 'Edited local Macros skill');
$oldReference = "$root/resources/boost/skills/laravel-array-macros/references/catalog.md";
check(symlink($oldReference, "$macrosSkill/references/catalog.md"), 'Cannot create old Macros reference link');
file_put_contents("$cli/macros.json", '{"presets":["laravel"],"laravel_macros":true,"skills_target":"legacy-skills"}');
[$status, $output] = run([...$sync, '--config=macros.json', '--target=legacy-macros-rules', '--write-config'], $cli);
check($status === 0 && !is_file("$cli/legacy-macros-rules/011-laravel-macros.md"), $output);
check(file_get_contents("$macrosSkill/SKILL.md") === 'Edited local Macros skill', 'CLI replaced a local Macros skill');
check(readlink("$macrosSkill/references/catalog.md") === $oldReference, 'CLI removed an old Macros reference link');
check(!array_key_exists('laravel_macros', json_decode(file_get_contents("$cli/macros.json"), true, flags: JSON_THROW_ON_ERROR)), 'CLI saved the retired Macros option');

file_put_contents("$cli/artisan", '<?php file_put_contents(__DIR__ . "/artisan-called", "yes");');
[$status, $output] = run([...$sync, '--presets=laravel', '--write-config', '--boost-update', '--dry-run'], $cli);
check($status === 0 && str_contains($output, '[dry-run] skip boost:update'), $output);
check(!str_contains($output, 'Falling back') && !str_contains($output, '[dry-run] copy'), $output);
foreach (['.ai', '.pfm-guidelines.json', 'artisan-called'] as $path) {
    check(!file_exists("$cli/$path"), "Dry run wrote $path");
}

if (!mkdir("$cli/links") && !is_dir("$cli/links")) {
    throw new \RuntimeException(sprintf('Directory "%s" was not created', "$cli/links"));
}
$legacy = "$root/resources/boost/guidelines/_core/core.md";
symlink($legacy, "$cli/links/01-core.md");
symlink('my-missing-local-rule.md', "$cli/links/10-laravel.md");
[$status, $output] = run([...$sync, '--presets=laravel', '--skills=false', '--target=links'], $cli);
check($status === 0 && realpath("$cli/links/01-core.md") === "$root/resources/guidelines/_core/core.md", $output);
check(readlink("$cli/links/10-laravel.md") === 'my-missing-local-rule.md', 'Removed a foreign dangling link');

file_put_contents("$cli/blocking-file", 'custom');
[$status, $output] = run([...$sync, '--presets=laravel', '--dry-run', '--target=blocking-file/guidelines'], $cli);
check($status === 1 && str_contains($output, 'blocked by a file'), $output);
check(file_get_contents("$cli/blocking-file") === 'custom', 'Modified a blocking file');

file_put_contents("$cli/.pepper-guidelines.json", '{"presets":["nuxt-ui"],"target":"legacy"}');
[$status, $output] = run([...$sync, '--skills=false'], $cli);
check($status === 0 && is_file("$cli/legacy/11-nuxt-ui.md"), $output);
$defaultConfig = '{"presets":["laravel"],"target":"default-rules","skills_target":"untouched-skills"}';
file_put_contents("$cli/.pfm-guidelines.json", $defaultConfig);
[$status, $output] = run([...$sync, '--skills=false'], $cli);
check($status === 0 && is_file("$cli/default-rules/10-laravel.md") && !is_dir("$cli/untouched-skills"), $output);
check(file_get_contents("$cli/.pfm-guidelines.json") === $defaultConfig, 'Saved config without --write-config');

$explicit = '{"presets":["nuxt-ui"],"target":"unused"}';
file_put_contents("$cli/custom.json", $explicit);
if (!mkdir("$cli/protected") && !is_dir("$cli/protected")) {
    throw new \RuntimeException(sprintf('Directory "%s" was not created', "$cli/protected"));
}
symlink("$cli/protected", "$cli/blocked");
$retry = [...$sync, '--config=custom.json', '--presets=laravel', '--skills=false', '--target=blocked/rules'];
[$status, $output] = run($retry, $cli);
check($status === 1 && str_contains($output, 'directory is a symlink'), $output);
check(file_get_contents("$cli/custom.json") === $explicit, 'Changed failing config without --write-config');
[$status, $output] = run([...$retry, '--write-config'], $cli);
check($status === 1 && !is_dir("$cli/protected/rules"), $output);
$saved = json_decode(file_get_contents("$cli/custom.json"), true, flags: JSON_THROW_ON_ERROR);
check($saved['target'] === 'blocked/rules' && $saved['presets'] === ['laravel'] && $saved['skills'] === false, 'Unexpected config after install error');
check(file_get_contents("$cli/.pfm-guidelines.json") === $defaultConfig, 'Explicit config changed default config');
unlink("$cli/blocked");
[$status, $output] = run([...$sync, '--config=custom.json'], $cli);
check($status === 0 && is_file("$cli/blocked/rules/10-laravel.md"), $output);

if (!mkdir("$cli/foreign-skill-target") && !is_dir("$cli/foreign-skill-target")) {
    throw new \RuntimeException(sprintf('Directory "%s" was not created', "$cli/foreign-skill-target"));
}
if (!mkdir("$cli/custom-skills") && !is_dir("$cli/custom-skills")) {
    throw new \RuntimeException(sprintf('Directory "%s" was not created', "$cli/custom-skills"));
}
symlink("$cli/foreign-skill-target", "$cli/custom-skills/laravel-queues");
[$status, $output] = run([...$sync, '--presets=laravel', '--skills-target=custom-skills'], $cli);
check($status === 1 && is_link("$cli/custom-skills/laravel-queues") && !is_file("$cli/foreign-skill-target/SKILL.md"), $output);
echo "CLI fixtures passed.\n";
