<?php

namespace PodTech\Skill\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Installs GitHub Copilot instructions for PodTech conventions.
 *
 * Usage:
 *   php artisan podtech:copilot                (interactive)
 *   php artisan podtech:copilot --api          (API project)
 *   php artisan podtech:copilot --inertia      (Inertia + shadcn-vue)
 *   php artisan podtech:copilot --force        (overwrite without prompt)
 *
 * @package PodTech\Skill\Commands
 */
class CopilotSetupCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'podtech:copilot
                            {--api     : Install instructions for API projects}
                            {--inertia : Install instructions for Inertia + shadcn-vue projects}
                            {--force   : Overwrite existing file without confirmation}';

    /**
     * @var string
     */
    protected $description = 'Install GitHub Copilot instructions for PodTech conventions';

    public function handle(): int
    {
        $type = $this->resolveType();

        if ($type === null) {
            return self::FAILURE;
        }

        $source = __DIR__ . "/../../resources/copilot/podtech-{$type}.md";
        $target = base_path('.github/copilot-instructions.md');

        if (! File::exists($source)) {
            $this->error("Copilot instructions file not found: podtech-{$type}.md");
            return self::FAILURE;
        }

        if (File::exists($target) && ! $this->option('force')) {
            if (! $this->confirm('.github/copilot-instructions.md already exists. Overwrite?')) {
                $this->info('Operation cancelled.');
                return self::SUCCESS;
            }
        }

        File::ensureDirectoryExists(dirname($target));
        File::copy($source, $target);

        $this->newLine();
        $this->info("  ✓ Copilot instructions ({$type}) → .github/copilot-instructions.md");
        $this->info('✅ Done. Restart VS Code to activate.');

        return self::SUCCESS;
    }

    private function resolveType(): ?string
    {
        if ($this->option('api') && $this->option('inertia')) {
            $this->error('Cannot use both --api and --inertia.');
            return null;
        }

        if ($this->option('api')) {
            return 'api';
        }

        if ($this->option('inertia')) {
            return 'inertia';
        }

        return $this->choice(
            'Project type?',
            ['api' => 'API (PHP only)', 'inertia' => 'Inertia + shadcn-vue'],
            'api',
        );
    }
}
