<?php

declare(strict_types=1);

use Laravel\Boost\Install\Agents\Codex;
use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\SkillComposer;
use Laravel\Boost\Install\SkillWriter;
use Laravel\Boost\Support\RenderFailures;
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

test('publishes the shared skills for Codex without optional guidance or SDKs', function (): void {
    $this->project->installPackages([]);
    $app = $this->project->bootBoost();
    $composer = $app->make(GuidelineComposer::class)->config($this->selection);
    $rendered = $composer->guidelines()->get('pepperfm/ai-guidelines/core')['content'];

    expect(substr_count($rendered, '<!-- BEGIN: _core/core.md -->'))->toBe(1)
        ->and(substr_count($rendered, '<!-- BEGIN: laravel/core.md -->'))->toBe(1)
        ->and($rendered)->not->toContain(
            'nuxt-ui/core.md',
            'laravel/macros.md',
            'laravel-array-macros',
            '@verbatim',
            '@endif'
        )
        ->and($app->make(RenderFailures::class)->paths())->toBeEmpty();

    $skills = new SkillComposer($app->make(ProjectManager::class), $this->selection)->skills();
    expect($skills->keys()->all())->not->toContain('spatie-laravel-data', 'laravel-data-development', 'laravel-array-macros', 'ssd-for-laravel');
    $shared = $skills->filter(static fn($skill): bool => $skill->package === 'pepperfm/ai-guidelines');
    expect($shared->keys()->all())->toEqualCanonicalizing([
        'laravel-php-style', 'laravel-sail-and-tests', 'laravel-queues'
    ])
        ->and($app->make(SkillParseFailures::class)->all())->toBeEmpty();

    $codex = $app->make(Codex::class);
    $destination = $this->project->path . '/' . $codex->skillsPath();
    $writer = new SkillWriter($codex);
    $this->project->files->ensureDirectoryExists("$destination/local-plan");
    $this->project->files->put("$destination/local-plan/SKILL.md", 'Independent local skill');

    expect($writer->sync($shared))->not->toContain(SkillWriter::FAILED);
    foreach ($shared->keys() as $id) {
        $entry = "$destination/$id/SKILL.md";
        expect(skillMetadata($this->project->files->get($entry))['name'])->toBe($id);
        expectMarkdownLinks($this->project->files, $entry);
    }
    expect($this->project->files->get("$destination/local-plan/SKILL.md"))->toBe('Independent local skill');

    $app['config']->set('boost.skills.exclude', ['laravel-queues']);
    $app['config']->set('boost.guidelines.exclude', ['pepperfm/ai-guidelines/core']);
    expect(new SkillComposer($app->make(ProjectManager::class), $this->selection)->skills()->all())
        ->not->toHaveKey('laravel-queues')
        ->and($app->make(GuidelineComposer::class)->config($this->selection)->guidelines()->all())
        ->not->toHaveKey('pepperfm/ai-guidelines/core');
});

test('renders optional routing and publishes the distinct Spatie skills when available', function (): void {
    $this->project->installPackages([
        'spatie/laravel-data' => '*',
        'pepperfm/ssd-for-laravel' => '*',
        'pepperfm/macros-for-laravel' => '*',
    ]);

    // Only the JavaScript package scan is synthetic. The PHP packages are Composer-installed.
    $this->project->writeJson('package.json', ['dependencies' => ['@nuxt/ui' => 'latest']]);
    $app = $this->project->bootBoost();
    $composer = $app->make(GuidelineComposer::class)->config($this->selection);
    $rendered = $composer->guidelines()->get('pepperfm/ai-guidelines/core')['content'];

    expect(substr_count($rendered, '<!-- BEGIN: nuxt-ui/core.md -->'))->toBe(1)
        ->and(substr_count($rendered, '<!-- BEGIN: laravel/macros.md -->'))->toBe(1)
        ->and($rendered)->toContain('laravel-array-macros', 'vendor')->not->toContain('@verbatim', '@endif')
        ->and(trim($rendered))->not->toEndWith('---')
        ->and(strlen($rendered))->toBeLessThanOrEqual(4608, 'Shared Boost guidance exceeds the 4.5 KiB budget')
        ->and($app->make(RenderFailures::class)->paths())->toBeEmpty();

    $project = $app->make(ProjectManager::class);
    $skills = new SkillComposer($project, $this->selection)->skills();
    expect($skills->get('spatie-laravel-data')?->package)->toBe('pepperfm/ai-guidelines')
        ->and($skills->all())->not->toHaveKey('laravel-data-development');
    $this->selection->aiGuidelines[] = 'spatie/laravel-data';
    $this->selection->aiGuidelines[] = 'pepperfm/ssd-for-laravel';
    $selected = new SkillComposer($project, $this->selection)->skills();
    expect($selected->get('laravel-data-development')?->package)->toBe('spatie/laravel-data')
        ->and($selected->get('ssd-for-laravel')?->package)->toBe('pepperfm/ssd-for-laravel');

    $codex = $app->make(Codex::class);
    $writer = new SkillWriter($codex);
    $destination = $this->project->path . '/' . $codex->skillsPath();
    expect($writer->sync($selected->only(['spatie-laravel-data', 'laravel-data-development'])))->not->toContain(SkillWriter::FAILED);
    $preferences = $this->project->files->get("$destination/spatie-laravel-data/SKILL.md");
    expect($preferences)->toContain('laravel-data-development')->not->toContain('@if(', '@endif')
        ->and(skillMetadata($preferences)['name'])->toBe('spatie-laravel-data')
        ->and("$destination/laravel-data-development/SKILL.md")->toBeFile()
        ->and($app->make(SkillParseFailures::class)->all())->toBeEmpty();
});

test('reports a broken Blade guideline and still renders healthy guidance', function (): void {
    $this->project->installPackages([]);
    $path = $this->project->path . '/.ai/guidelines';
    $this->project->files->ensureDirectoryExists($path);
    $this->project->files->put("$path/broken.blade.php", '@php throw new \RuntimeException("Fixture failure"); @endphp');

    $app = $this->project->bootBoost();
    $composed = $app->make(GuidelineComposer::class)->config($this->selection)->compose();

    expect($app->make(RenderFailures::class)->failedFor("$path/broken.blade.php"))->toBeTrue()
        ->and($composed)->toContain('<!-- BEGIN: _core/core.md -->')->not->toContain('Fixture failure');
});
