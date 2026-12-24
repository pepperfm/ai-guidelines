<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Component;
use Illuminate\View\ViewServiceProvider;
use Laravel\Boost\Support\RenderFailures;
use Laravel\Boost\Support\SkillParseFailures;
use Symfony\Component\Process\Process;

final class ProjectFixture
{
    public const string REPOSITORY = __DIR__ . '/../..';

    public readonly string $path;
    public readonly Filesystem $files;

    private readonly string $originalDirectory;

    public function __construct()
    {
        $this->originalDirectory = getcwd();
        $this->path = realpath(sys_get_temp_dir()) . '/pfm-guidelines-' . bin2hex(random_bytes(12));
        $this->files = new Filesystem();
        if (!$this->files->makeDirectory($this->path, 0700)) {
            throw new \RuntimeException("Cannot create fixture at {$this->path}");
        }
    }

    public function process(array $command, array $env = []): Process
    {
        return new Process(command: $command, cwd: $this->path, env: $env, timeout: 60);
    }

    public function writeJson(string $file, array $data): void
    {
        $this->files->put("{$this->path}/$file", json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
    }

    public function installPackages(array $required, array $transitive = []): void
    {
        $repositories = [[
            'type' => 'path',
            'url' => realpath(self::REPOSITORY),
            'options' => ['versions' => ['pepperfm/ai-guidelines' => 'dev-fixture']],
        ]];

        if ($transitive !== []) {
            $this->files->ensureDirectoryExists("$this->path/bridge");
            $this->writeJson('bridge/composer.json', ['name' => 'fixture/bridge', 'require' => $transitive]);
            $repositories[] = ['type' => 'path', 'url' => 'bridge', 'options' => ['versions' => ['fixture/bridge' => 'dev-fixture']]];
            $required['fixture/bridge'] = 'dev-fixture';
        }

        $installed = require self::REPOSITORY . '/vendor/composer/installed.php';
        foreach ($installed['versions'] as $name => $package) {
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
        $this->writeJson('composer.json', [
            'name' => 'fixture/boost-delivery',
            'require' => ['pepperfm/ai-guidelines' => 'dev-fixture', 'laravel/framework' => '*'] + $required,
            'repositories' => $repositories,
        ]);

        $this->process(
            ['composer', 'update', '--no-cache', '--no-plugins', '--no-scripts', '--no-interaction', '--no-audit', '--no-progress'],
            [
                'COMPOSER' => false,
                'COMPOSER_HOME' => "$this->path/.composer",
                'COMPOSER_VENDOR_DIR' => false,
                'COMPOSER_BIN_DIR' => false,
                'COMPOSER_DISABLE_NETWORK' => '1',
            ],
        )->mustRun();
    }

    public function bootBoost(): Application
    {
        chdir($this->path);
        $app = new Application($this->path);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);
        Component::forgetFactory();
        Component::flushCache();

        $cache = $this->path . '/blade-cache';
        $this->files->ensureDirectoryExists($cache);
        $app->instance('config', new Repository(['view' => ['paths' => [], 'compiled' => $cache]]));
        $app->singleton(RenderFailures::class);
        $app->singleton(SkillParseFailures::class);
        $app->register(FilesystemServiceProvider::class);
        $app->register(ViewServiceProvider::class);

        return $app;
    }

    public function cleanup(): void
    {
        chdir($this->originalDirectory);
        if (is_link($this->path)) {
            $this->files->delete($this->path);

            return;
        }

        $this->files->deleteDirectory($this->path);
    }
}
