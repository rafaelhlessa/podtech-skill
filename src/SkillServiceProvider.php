<?php

namespace PodTech\Skill;

use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use PodTech\Skill\Commands\ClaudeCodeSetupCommand;
use PodTech\Skill\Commands\CopilotSetupCommand;
use PodTech\Skill\Commands\CursorSetupCommand;

/**
 * Service Provider for PodTech engineering conventions and AI skills.
 *
 * Publishes convention files to `.ai/upstream` and `.ai/local`, and
 * registers artisan commands to install rules for Cursor, GitHub Copilot,
 * and Claude Code.
 *
 * Usage:
 *   php artisan vendor:publish --tag=podtech-api      (API projects)
 *   php artisan vendor:publish --tag=podtech-inertia  (Inertia + shadcn-vue projects)
 *   php artisan podtech:cursor   [--api|--inertia] [--rpi]
 *   php artisan podtech:copilot  [--api|--inertia]
 *   php artisan podtech:claude   [--all|--rpi]
 *
 * @package PodTech\Skill
 */
class SkillServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CursorSetupCommand::class,
                CopilotSetupCommand::class,
                ClaudeCodeSetupCommand::class,
            ]);
        }

        $basePath     = __DIR__ . '/../resources/ai';
        $sharedPath   = $basePath . '/shared';
        $apiPath      = $basePath . '/api';
        $inertiaPath  = $basePath . '/inertia';
        $localPath    = $basePath . '/local';
        $agentsFile   = __DIR__ . '/../AGENTS.md';

        $upstreamTarget = base_path('.ai/upstream');
        $localTarget    = base_path('.ai/local');

        // API projects: shared + api + local
        $apiPublishes = $this->buildPublishArray(
            $sharedPath,
            $apiPath,
            $localPath,
            $upstreamTarget,
            $localTarget,
        );
        if (File::exists($agentsFile)) {
            $apiPublishes[$agentsFile] = base_path('AGENTS.md');
        }
        $this->publishes($apiPublishes, 'podtech-api');

        // Inertia projects: shared + inertia + local
        $inertiaPublishes = $this->buildPublishArray(
            $sharedPath,
            $inertiaPath,
            $localPath,
            $upstreamTarget,
            $localTarget,
        );
        if (File::exists($agentsFile)) {
            $inertiaPublishes[$agentsFile] = base_path('AGENTS.md');
        }
        $this->publishes($inertiaPublishes, 'podtech-inertia');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Build the publish array for a combination of directories.
     *
     * @param string $sharedPath   Shared conventions (all project types)
     * @param string $typePath     Type-specific conventions (api or inertia)
     * @param string $localPath    Local overrides template
     * @param string $upstreamTarget  Destination for upstream files
     * @param string $localTarget     Destination for local files
     * @return array<string, string>
     */
    private function buildPublishArray(
        string $sharedPath,
        string $typePath,
        string $localPath,
        string $upstreamTarget,
        string $localTarget,
    ): array {
        $publishes = [];

        $this->addFilesToPublish($publishes, $sharedPath, $upstreamTarget);

        if (File::isDirectory($typePath)) {
            $this->addFilesToPublish($publishes, $typePath, $upstreamTarget);
        }

        $this->addFilesToPublish($publishes, $localPath, $localTarget);

        return $publishes;
    }

    /**
     * Map all files in a directory to their publish destinations.
     *
     * @param array<string, string> $publishes
     */
    private function addFilesToPublish(
        array &$publishes,
        string $sourcePath,
        string $targetPath,
    ): void {
        if (! File::isDirectory($sourcePath)) {
            return;
        }

        foreach (File::allFiles($sourcePath) as $file) {
            $publishes[$file->getPathname()] =
                $targetPath . DIRECTORY_SEPARATOR . $file->getRelativePathname();
        }
    }
}
