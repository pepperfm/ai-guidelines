<?php

declare(strict_types=1);

namespace PepperFM\AiGuidelines\Cli;

final readonly class Installer
{
    public function __construct(
        private string $projectRoot,
        private bool $force = false,
        private bool $dryRun = false,
    ) {
    }

    public function install(Config $config): InstallResult
    {
        $result = new InstallResult();

        $targetBase = Paths::normalize(
            Paths::isAbsolute($config->target)
                ? $config->target
                : ($this->projectRoot . DIRECTORY_SEPARATOR . $config->target),
        );
        $packageBase = Paths::packageBase();
        $resourceBase = $packageBase . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'guidelines';

        if (!$this->ensureDir($targetBase, $result)) {
            return $result;
        }

        $coreSrc = $resourceBase . DIRECTORY_SEPARATOR . '_core' . DIRECTORY_SEPARATOR . 'core.md';

        if (is_file($coreSrc)) {
            $coreDst = $config->isFlat()
                ? $targetBase . DIRECTORY_SEPARATOR . '01-core.md'
                : $targetBase . DIRECTORY_SEPARATOR . '_core' . DIRECTORY_SEPARATOR . 'core.md';

            $this->linkOrCopy($config, $coreSrc, $coreDst, $result);
        }

        foreach ($config->presets as $presetId) {
            $src = $resourceBase . DIRECTORY_SEPARATOR . $presetId . DIRECTORY_SEPARATOR . 'core.md';

            if (!is_file($src)) {
                $result->addError("Preset '$presetId': source not found: $src");
                continue;
            }

            if ($config->isFlat()) {
                $dst = $targetBase . DIRECTORY_SEPARATOR . Presets::flatFileName($presetId);
                $this->linkOrCopy($config, $src, $dst, $result);
                continue;
            }

            $dstDir = $targetBase . DIRECTORY_SEPARATOR . $presetId;
            $dst = $dstDir . DIRECTORY_SEPARATOR . 'core.md';

            $this->linkOrCopy($config, $src, $dst, $result);
        }

        if ($config->skills) {
            $this->installSkills($config, $packageBase, $result);
        }

        return $result;
    }

    private function installSkills(Config $config, string $packageBase, InstallResult $result): void
    {
        $skillsResourceBase = $packageBase . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'boost' . DIRECTORY_SEPARATOR . 'skills';
        if (!is_dir($skillsResourceBase)) {
            $result->addWarning("Skills resource dir not found: $skillsResourceBase");
            return;
        }

        $skillsTargetBase = Paths::normalize(
            Paths::isAbsolute($config->skillsTarget)
                ? $config->skillsTarget
                : ($this->projectRoot . DIRECTORY_SEPARATOR . $config->skillsTarget),
        );
        if (!$this->ensureDir($skillsTargetBase, $result)) {
            return;
        }

        // Optional: index/readme for humans.
        $readmeSrc = $skillsResourceBase . DIRECTORY_SEPARATOR . 'README.md';
        if (is_file($readmeSrc)) {
            $readmeDst = $skillsTargetBase . DIRECTORY_SEPARATOR . 'README.md';
            $this->linkOrCopy($config, $readmeSrc, $readmeDst, $result);
        }

        $skillNames = Skills::forConfig($config);

        foreach ($skillNames as $skillName) {
            $srcDir = $skillsResourceBase . DIRECTORY_SEPARATOR . $skillName;
            if (!is_dir($srcDir)) {
                $result->addWarning("Skill '$skillName' not found: $srcDir");
                continue;
            }

            $dstDir = $skillsTargetBase . DIRECTORY_SEPARATOR . $skillName;
            $this->installTree($config, $srcDir, $dstDir, $result);
        }
    }

    private function installTree(Config $config, string $srcDir, string $dstDir, InstallResult $result): void
    {
        if (!$this->ensureDir($dstDir, $result)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($srcDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            $srcPath = $item->getPathname();
            $rel = substr($srcPath, strlen($srcDir) + 1);
            $dstPath = $dstDir . DIRECTORY_SEPARATOR . $rel;

            if ($item->isDir()) {
                continue;
            }

            $this->linkOrCopy($config, $srcPath, $dstPath, $result);
        }
    }

    private function ensureDir(string $dir, InstallResult $result): bool
    {
        $parent = $dir;
        while ($parent !== $this->projectRoot) {
            if (is_link($parent)) {
                $result->addError("Installation directory is a symlink: $parent");
                return false;
            }

            if (file_exists($parent) && !is_dir($parent)) {
                $result->addError("Installation directory is blocked by a file: $parent");
                return false;
            }

            $next = dirname($parent);
            if ($next === $parent) {
                break;
            }
            $parent = $next;
        }

        if (is_dir($dir)) {
            return true;
        }

        if ($this->dryRun) {
            $result->addAction("[dry-run] mkdir -p $dir");
            return true;
        }

        if (@mkdir($dir, 0777, true) === false && !is_dir($dir)) {
            $result->addError("Failed to create directory: $dir");
            return false;
        }

        $result->addAction("mkdir -p $dir");
        return true;
    }

    private function linkOrCopy(Config $config, string $src, string $dst, InstallResult $result): void
    {
        if (!$this->ensureDir(dirname($dst), $result)) {
            return;
        }

        if (is_link($dst) || file_exists($dst)) {
            if (!$this->force && $this->isAlreadyCorrect($config, $src, $dst)) {
                $result->addSkipped($dst . ' (already up to date)');
                return;
            }

            if (!$this->force && !$this->isLegacyGuidelineLink($src, $dst)) {
                $result->addSkipped($dst . ' (exists, use --force to overwrite)');
                return;
            }

            if (!$this->remove($dst, $result)) {
                return;
            }
        }

        if ($config->isSymlink()) {
            if ($this->createSymlink($src, $dst, $result)) {
                return;
            }

            if (file_exists($dst) || is_link($dst)) {
                $result->addError("Destination appeared during installation: $dst");
                return;
            }

            $result->addWarning("Symlink failed for $dst. Falling back to copy.");
        }

        $this->copyFile($src, $dst, $result);
    }

    private function isLegacyGuidelineLink(string $src, string $dst): bool
    {
        if (!is_link($dst) || file_exists($dst)) {
            return false;
        }

        $resources = Paths::packageBase() . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR;
        $guidelines = $resources . 'guidelines' . DIRECTORY_SEPARATOR;
        if (!str_starts_with($src, $guidelines)) {
            return false;
        }

        $legacy = $resources . 'boost' . DIRECTORY_SEPARATOR . 'guidelines' . DIRECTORY_SEPARATOR
            . substr($src, strlen($guidelines));
        $link = readlink($dst);

        return $link === $legacy || $link === Paths::relative(dirname($dst), $legacy);
    }

    private function createSymlink(string $src, string $dst, InstallResult $result): bool
    {
        $relative = Paths::relative(dirname($dst), $src);

        if ($this->dryRun) {
            $result->addAction("[dry-run] symlink $relative -> $dst");
            return true;
        }

        if (@symlink($relative, $dst)) {
            $result->addAction("symlink $relative -> $dst");
            return true;
        }

        if (@symlink($src, $dst)) {
            $result->addAction("symlink $src -> $dst");
            return true;
        }

        return false;
    }

    private function copyFile(string $src, string $dst, InstallResult $result): void
    {
        if ($this->dryRun) {
            $result->addAction("[dry-run] copy $src -> $dst");
            return;
        }

        if (@copy($src, $dst) === false) {
            $result->addError("Failed to copy $src -> $dst");
            return;
        }

        $result->addAction("copy $src -> $dst");
    }

    private function remove(string $path, InstallResult $result): bool
    {
        if (!is_link($path) && !is_file($path)) {
            $result->addError("Cannot remove '$path' (not a file/symlink).");
            return false;
        }

        if ($this->dryRun) {
            $result->addAction("[dry-run] rm $path");
            return true;
        }

        if (@unlink($path) === false) {
            $result->addError("Failed to remove file: $path");
            return false;
        }

        $result->addAction("rm $path");
        return true;
    }

    private function isAlreadyCorrect(Config $config, string $src, string $dst): bool
    {
        if ($config->isSymlink() && is_link($dst)) {
            $resolved = realpath($dst);
            return $resolved !== false && $resolved === realpath($src);
        }

        if (is_file($dst) && is_file($src)) {
            return sha1_file($dst) === sha1_file($src);
        }

        return false;
    }
}

final class InstallResult
{
    /** @var array<int, string> */
    public array $actions = [];
    /** @var array<int, string> */
    public array $warnings = [];
    /** @var array<int, string> */
    public array $errors = [];
    /** @var array<int, string> */
    public array $skipped = [];

    public function ok(): bool
    {
        return $this->errors === [];
    }

    public function addAction(string $message): void
    {
        $this->actions[] = $message;
    }

    public function addWarning(string $message): void
    {
        $this->warnings[] = $message;
    }

    public function addError(string $message): void
    {
        $this->errors[] = $message;
    }

    public function addSkipped(string $message): void
    {
        $this->skipped[] = $message;
    }
}
