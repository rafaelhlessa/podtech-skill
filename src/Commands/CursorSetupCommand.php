<?php

namespace PodTech\Skill\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Installs Cursor rules (.mdc) and optional RPI skills for the project.
 *
 * Usage:
 *   php artisan podtech:cursor                   (interactive)
 *   php artisan podtech:cursor --api             (API project)
 *   php artisan podtech:cursor --inertia         (Inertia + shadcn-vue)
 *   php artisan podtech:cursor --rpi             (RPI workflow only)
 *   php artisan podtech:cursor --inertia --rpi   (both)
 *   php artisan podtech:cursor --inertia --force (overwrite without prompt)
 *
 * @package PodTech\Skill\Commands
 */
class CursorSetupCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'podtech:cursor
                            {--api      : Install rules for API projects (PHP only)}
                            {--inertia  : Install rules for Inertia + shadcn-vue projects}
                            {--rpi      : Install RPI overview rule and Cursor skills}
                            {--force    : Overwrite existing files without confirmation}';

    /**
     * @var string
     */
    protected $description = 'Install Cursor rules for PodTech conventions and optional RPI workflow';

    public function handle(): int
    {
        $installConvention = $this->option('api') || $this->option('inertia');
        $installRpi        = (bool) $this->option('rpi');
        $conventionType    = null;

        // Interactive mode when no flags given
        if (! $installConvention && ! $installRpi) {
            if (! $this->input->isInteractive()) {
                $this->error('Non-interactive mode requires --api, --inertia, and/or --rpi.');
                return self::FAILURE;
            }

            $conventionType    = $this->choice(
                'Project type?',
                ['api' => 'API (PHP only)', 'inertia' => 'Inertia + shadcn-vue'],
                'api',
            );
            $installConvention = true;
            $installRpi        = $this->confirm('Install RPI workflow (overview + Cursor skills)?', true);
        } else {
            $conventionType = $this->resolveTypeFromFlags();
            if ($conventionType === false) {
                return self::FAILURE;
            }
        }

        if ($installConvention && $conventionType === null) {
            $this->error('Convention install requested but no project type specified.');
            return self::FAILURE;
        }

        if ($installConvention) {
            if ($this->installConventionRule((string) $conventionType) === self::FAILURE) {
                return self::FAILURE;
            }
        }

        if ($installRpi) {
            if ($this->installRpiAssets() === self::FAILURE) {
                return self::FAILURE;
            }
        }

        $this->newLine();
        $this->info('✅ Cursor setup complete. Restart Cursor to activate the rules.');

        return self::SUCCESS;
    }

    // ------------------------------------------------------------------

    /** @return string|null|false */
    private function resolveTypeFromFlags(): string|null|false
    {
        if ($this->option('api') && $this->option('inertia')) {
            $this->error('Cannot use both --api and --inertia.');
            return false;
        }

        return match (true) {
            (bool) $this->option('api')     => 'api',
            (bool) $this->option('inertia') => 'inertia',
            default                         => null,
        };
    }

    private function cursorResourcePath(): string
    {
        return dirname(__DIR__, 2) . '/resources/cursor';
    }

    private function installConventionRule(string $type): int
    {
        $source = $this->cursorResourcePath() . "/podtech-{$type}.mdc";
        $target = base_path('.cursor/rules/podtech.mdc');

        if (! File::exists($source)) {
            $this->error("Rule file not found in package: podtech-{$type}.mdc");
            return self::FAILURE;
        }

        if (File::exists($target) && ! $this->option('force')) {
            if (! $this->confirm('.cursor/rules/podtech.mdc already exists. Overwrite?', true)) {
                $this->info('Convention rule skipped.');
                return self::SUCCESS;
            }
        }

        File::ensureDirectoryExists(dirname($target));
        File::copy($source, $target);

        $this->info("  ✓ Convention rule ({$type}) → .cursor/rules/podtech.mdc");

        return self::SUCCESS;
    }

    private function installRpiAssets(): int
    {
        $packageRoot  = $this->cursorResourcePath();
        $rpiRuleFile  = $packageRoot . '/rpi.mdc';
        $skillsSource = $packageRoot . '/skills';

        if (! File::exists($rpiRuleFile)) {
            $this->error('rpi.mdc not found in package.');
            return self::FAILURE;
        }

        if (! File::isDirectory($skillsSource)) {
            $this->error('RPI skills directory not found in package.');
            return self::FAILURE;
        }

        if ($this->rpiWouldOverwrite($rpiRuleFile, $skillsSource) && ! $this->option('force')) {
            if (! $this->confirm('RPI rule or skills already exist. Overwrite?', true)) {
                $this->info('RPI workflow skipped.');
                return self::SUCCESS;
            }
        }

        // Install rpi.mdc rule
        $rulesDir = base_path('.cursor/rules');
        File::ensureDirectoryExists($rulesDir);
        File::copy($rpiRuleFile, $rulesDir . '/rpi.mdc');
        $this->info('  ✓ RPI overview → .cursor/rules/rpi.mdc');

        // Install skills
        $skillsBase   = (string) realpath($skillsSource);
        $skillsTarget = base_path('.cursor/skills');
        File::ensureDirectoryExists($skillsTarget);

        foreach (File::allFiles($skillsSource) as $file) {
            $from     = $file->getRealPath();
            $relative = $this->relativePath($skillsBase, $from);
            $dest     = $skillsTarget . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

            File::ensureDirectoryExists(dirname($dest));
            File::copy($from, $dest);
        }

        $this->info('  ✓ RPI skills → .cursor/skills/ (brainstorm, research, plan, iterate, implement, investigate)');

        return self::SUCCESS;
    }

    private function rpiWouldOverwrite(string $rpiRuleFile, string $skillsSource): bool
    {
        if (File::exists(base_path('.cursor/rules/rpi.mdc'))) {
            return true;
        }

        $base = (string) realpath($skillsSource);

        foreach (File::allFiles($skillsSource) as $file) {
            $dest = base_path('.cursor/skills/' . $this->relativePath($base, $file->getRealPath()));
            if (File::exists($dest)) {
                return true;
            }
        }

        return false;
    }

    private function relativePath(string $base, string $filePath): string
    {
        $base = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $base), DIRECTORY_SEPARATOR);
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $filePath);
        $prefix = $base . DIRECTORY_SEPARATOR;

        return str_starts_with($path, $prefix)
            ? substr($path, strlen($prefix))
            : basename($path);
    }
}
