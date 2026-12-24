<?php

declare(strict_types=1);

use Laravel\Boost\Install\Agents\Codex;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Install\SkillWriter;
use Laravel\Boost\Install\ThirdPartyPackage;
use Laravel\Boost\Support\SkillParseFailures;
use Laravel\Roster\ProjectManager;
use Tests\Support\ProjectFixture;

use function Tests\Support\expectMarkdownLinks;
use function Tests\Support\skillMetadata;

beforeEach(function (): void {
    $this->project = new ProjectFixture();
    $this->selection = new GuidelineConfig();
    $this->selection->aiGuidelines = ['pepperfm/ai-guidelines'];
});

afterEach(function (): void {
    $this->project->cleanup();
});

dataset('published SDK skills', [
    'Macros' => ['pepperfm/macros-for-laravel', 'laravel-array-macros'],
    'SSD' => ['pepperfm/ssd-for-laravel', 'ssd-for-laravel'],
]);

test('keeps installed transitive SDK skills out of discovery and publication', function (string $package, string $id): void {
    $this->project->installPackages([], transitive: [$package => '*']);
    $source = "{$this->project->path}/vendor/$package/resources/boost/skills/$id/SKILL.md";
    expect($source)->toBeFile("Expected the real transitive dependency $package and its skill");

    $app = $this->project->bootBoost();
    $project = $app->make(ProjectManager::class);
    $this->selection->aiGuidelines[] = $package;

    expect(ThirdPartyPackage::discover($project)->all())->not->toHaveKey($package)
        ->and(new SkillComposer($project, $this->selection)->skills()->all())->not->toHaveKey($id);
})->with('published SDK skills');

test('publishes an opted-in SDK skill once, including its references, and honors local overrides', function (string $package, string $id): void {
    $this->project->installPackages([$package => '*']);
    $app = $this->project->bootBoost();
    $project = $app->make(ProjectManager::class);
    $composer = new SkillComposer($project, $this->selection);
    $source = "{$this->project->path}/vendor/$package/resources/boost/skills/$id";
    expect("$source/SKILL.md")->toBeFile("Expected a published skill from $package")
        ->and(ThirdPartyPackage::discover($project)->get($package)?->hasGuidelines)->toBeFalse()
        ->and($composer->skills()->all())->not->toHaveKey($id);

    $codex = $app->make(Codex::class);
    $target = $this->project->path . '/' . $codex->skillsPath() . "/$id";
    $writer = new SkillWriter($codex);
    $this->project->files->ensureDirectoryExists(dirname($target));
    // Simulate an earlier managed destination with a stale package link.
    symlink("{$this->project->path}/vendor/pepperfm/ai-guidelines/resources/boost/skills/$id", $target);

    $this->selection->aiGuidelines[] = $package;
    $selected = $composer->config($this->selection)->skills()->only([$id]);
    expect($selected->keys()->all())->toBe([$id])
        ->and($selected->get($id)?->package)->toBe($package)
        ->and(realpath($selected->get($id)->path))->toBe(realpath($source))
        ->and($app->make(SkillParseFailures::class)->all())->toBeEmpty();

    $refs = array_map(basename(...), $this->project->files->glob("$source/references/*.md"));
    expect($refs)->not->toBeEmpty()
        ->and($writer->sync($selected, [$id]))->not->toContain(SkillWriter::FAILED)
        ->and(is_link($target))->toBeFalse()
        ->and(skillMetadata($this->project->files->get("$target/SKILL.md"))['name'])->toBe($id)
        ->and(strlen($this->project->files->get("$target/SKILL.md")))->toBeLessThanOrEqual(3072);
    expectMarkdownLinks($this->project->files, "$target/SKILL.md");
    expect(array_map(basename(...), $this->project->files->glob("$target/references/*.md")))->toBe($refs);
    $installedPaths = ["$target/SKILL.md"];
    foreach ($refs as $ref) {
        expectMarkdownLinks($this->project->files, "$target/references/$ref");
        $installedPaths[] = "$target/references/$ref";
    }

    $before = array_map($this->project->files->get(...), $installedPaths);
    expect($writer->sync($selected, [$id]))->not->toContain(SkillWriter::FAILED)
        ->and(array_map($this->project->files->get(...), $installedPaths))->toBe($before);

    $app['config']->set('boost.skills.exclude', [$id]);
    expect($composer->config($this->selection)->skills()->all())->not->toHaveKey($id);
    $app['config']->set('boost.skills.exclude', []);
    $local = "{$this->project->path}/.ai/skills/$id";
    $this->project->files->ensureDirectoryExists($local);
    $entry = "---\nname: $id\ndescription: Local project policy\n---\nLocal override\n";
    $this->project->files->put("$local/SKILL.md", $entry);
    $this->project->files->put("$local/local.md", 'Local addition');

    $override = $composer->config($this->selection)->skills()->only([$id]);
    expect($override->get($id)?->path)->toBe($local)
        ->and($writer->sync($override, [$id]))->not->toContain(SkillWriter::FAILED)
        ->and($this->project->files->get("$target/local.md"))->toBe('Local addition')
        ->and($this->project->files->get("$target/SKILL.md"))->toBe($entry);

    $app['config']->set('boost.skills.exclude', [$id]);
    expect($composer->config($this->selection)->skills()->get($id)?->path)->toBe($local);
})->with('published SDK skills');
