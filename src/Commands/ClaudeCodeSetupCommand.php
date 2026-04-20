<?php

namespace PodTech\Skill\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Installs PodTech skills for Claude Code CLI.
 *
 * Skills are copied to `.claude/skills/` within the project directory,
 * making them available for project-scoped Claude Code sessions.
 *
 * To install globally (all projects), copy from vendor to ~/.claude/skills/:
 *   cp -r vendor/podtech/skill/resources/claude/skills/* ~/.claude/skills/
 *
 * Usage:
 *   php artisan podtech:claude                 (all skills)
 *   php artisan podtech:claude --backend       (backend-laravel only)
 *   php artisan podtech:claude --frontend      (frontend-shadcn only)
 *   php artisan podtech:claude --database      (database-modeling only)
 *   php artisan podtech:claude --rpi           (RPI workflow skills only)
 *   php artisan podtech:claude --force         (overwrite without prompt)
 *
 * @package PodTech\Skill\Commands
 */
class ClaudeCodeSetupCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'podtech:claude
                            {--backend  : Install backend-laravel skill}
                            {--frontend : Install frontend-shadcn skill}
                            {--database : Install database-modeling skill}
                            {--rpi      : Install RPI workflow skills (brainstorm, research, plan, iterate, implement, investigate)}
                            {--all      : Install all skills (default when no flag given)}
                            {--force    : Overwrite existing skills without confirmation}';

    /**
     * @var string
     */
    protected $description = 'Install PodTech skills for Claude Code CLI (.claude/skills/)';

    /** @var array<string, string> Map of flag → skill directory name */
    private const PODTECH_SKILLS = [
        'backend'  => 'backend-laravel',
        'frontend' => 'frontend-shadcn',
        'database' => 'database-modeling',
    ];

    /** @var list<string> RPI workflow skill names */
    private const RPI_SKILLS = [
        'brainstorm',
        'research',
        'plan',
        'iterate',
        'implement',
        'investigate',
    ];

    public function handle(): int
    {
        $installAll = $this->option('all')
            || (
                ! $this->option('backend')
                && ! $this->option('frontend')
                && ! $this->option('database')
                && ! $this->option('rpi')
            );

        $skillsSource = __DIR__ . '/../../resources/claude/skills';
        $skillsTarget = base_path('.claude/skills');

        $installed = 0;

        // --- PodTech skills ---
        foreach (self::PODTECH_SKILLS as $flag => $skillName) {
            if (! $installAll && ! $this->option($flag)) {
                continue;
            }

            $result = $this->installSkill($skillsSource, $skillsTarget, $skillName);

            if ($result === self::FAILURE) {
                return self::FAILURE;
            }

            $installed++;
        }

        // --- RPI skills ---
        if ($installAll || $this->option('rpi')) {
            foreach (self::RPI_SKILLS as $skillName) {
                $result = $this->installSkill($skillsSource, $skillsTarget, $skillName);

                if ($result === self::FAILURE) {
                    return self::FAILURE;
                }

                $installed++;
            }
        }

        // --- Agents ---
        if ($installAll || $this->option('rpi')) {
            $agentsSource = __DIR__ . '/../../resources/claude/agents';
            $agentsTarget = base_path('.claude/agents');

            if (File::isDirectory($agentsSource)) {
                $this->copyDirectory($agentsSource, $agentsTarget);
                $this->info('  ✓ Claude agents → .claude/agents/');
            }
        }

        $this->newLine();
        $this->info("✅ {$installed} skill(s) installed in .claude/skills/");
        $this->newLine();
        $this->line('  To install globally (available in all projects):');
        $this->line('  <comment>cp -r .claude/skills/* ~/.claude/skills/</comment>');

        return self::SUCCESS;
    }

    // ------------------------------------------------------------------

    private function installSkill(
        string $sourceBase,
        string $targetBase,
        string $skillName,
    ): int {
        $src = $sourceBase . DIRECTORY_SEPARATOR . $skillName;
        $dst = $targetBase . DIRECTORY_SEPARATOR . $skillName;

        if (! File::isDirectory($src)) {
            $this->warn("  ⚠ Skill not found in package: {$skillName}");
            return self::SUCCESS;
        }

        if (File::isDirectory($dst) && ! $this->option('force')) {
            if (! $this->confirm(".claude/skills/{$skillName} already exists. Overwrite?", true)) {
                $this->info("  - {$skillName} skipped.");
                return self::SUCCESS;
            }
        }

        $this->copyDirectory($src, $dst);
        $this->info("  ✓ {$skillName} → .claude/skills/{$skillName}");

        return self::SUCCESS;
    }

    private function copyDirectory(string $src, string $dst): void
    {
        File::ensureDirectoryExists($dst);

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            /** @var \SplFileInfo $item */
            $target = $dst . DIRECTORY_SEPARATOR . $iterator->getSubPathname();

            if ($item->isDir()) {
                File::ensureDirectoryExists($target);
            } else {
                File::copy($item->getPathname(), $target);
            }
        }
    }
}
