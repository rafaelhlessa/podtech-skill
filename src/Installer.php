<?php

namespace PodTech\Skill;

use Composer\Script\Event;

class Installer
{
    private const SKILLS = [
        'backend-laravel',
        'frontend-shadcn',
        'database-modeling',
    ];

    public static function install(Event $event): void
    {
        $io = $event->getIO();
        $extra = $event->getComposer()->getPackage()->getExtra();
        $config = $extra['podtech-skill'] ?? [];

        $packageDir = realpath(__DIR__ . '/../');
        $projectRoot = realpath(getcwd());

        $io->write('');
        $io->write('<info>PodTech Skills — Instalando...</info>');
        $io->write('');

        if ($config['install-claude-code'] ?? true) {
            static::installClaudeCode($io, $packageDir, $projectRoot);
        }

        if ($config['install-cursor'] ?? true) {
            static::installCursor($io, $packageDir, $projectRoot);
        }

        $io->write('');
        $io->write('<info>✅ PodTech Skills instaladas com sucesso!</info>');
        $io->write('');
        $io->write('  Skills disponíveis:');

        foreach (self::SKILLS as $skill) {
            $io->write("    · $skill");
        }

        $io->write('');
        $io->write('  Documentação: vendor/podtech/skill/README.md');
        $io->write('');
    }

    // ------------------------------------------------------------------
    // Claude Code
    // ------------------------------------------------------------------

    private static function installClaudeCode(
        $io,
        string $packageDir,
        string $projectRoot
    ): void {
        $io->write('<comment>→ Claude Code (.claude/skills/)</comment>');

        $targetBase = $projectRoot . '/.claude/skills';

        foreach (self::SKILLS as $skill) {
            $src = $packageDir . '/skills/' . $skill;
            $dst = $targetBase . '/' . $skill;

            static::copyDirectory($src, $dst);
            $io->write("  ✓ $skill");
        }
    }

    // ------------------------------------------------------------------
    // Cursor
    // ------------------------------------------------------------------

    private static function installCursor(
        $io,
        string $packageDir,
        string $projectRoot
    ): void {
        $io->write('<comment>→ Cursor (.cursor/rules/)</comment>');

        $srcDir = $packageDir . '/cursor-rules';
        $dstDir = $projectRoot . '/.cursor/rules';

        static::ensureDir($dstDir);

        foreach (glob($srcDir . '/*.mdc') as $file) {
            $name = basename($file);
            copy($file, $dstDir . '/' . $name);
            $io->write("  ✓ $name");
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private static function copyDirectory(string $src, string $dst): void
    {
        static::ensureDir($dst);

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $target = $dst . DIRECTORY_SEPARATOR . $iterator->getSubPathname();

            if ($item->isDir()) {
                static::ensureDir($target);
            } else {
                copy($item->getPathname(), $target);
            }
        }
    }

    private static function ensureDir(string $path): void
    {
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }
}
