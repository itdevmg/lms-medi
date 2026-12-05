<?php

declare(strict_types=1);

namespace App\Core\Console;

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('module:list {--permissions : Tampilkan detail permission setiap modul}')]
#[Description('Menampilkan semua modul yang terdaftar beserta statusnya')]
final class ListModulesCommand extends Command
{
    public function handle(ModuleRegistry $registry): int
    {
        $modules = $registry->all();

        if ($modules->isEmpty()) {
            $this->components->warn('Belum ada modul yang terdaftar di app/Modules.');

            return self::SUCCESS;
        }

        if (! $this->option('permissions')) {
            $this->table(
                ['Key', 'Name', 'Group', 'Navigation', 'Abilities Count', 'Enabled'],
                $modules->map(fn (Module $module): array => [
                    $module->key(),
                    $module->name(),
                    $module->group(),
                    $module->navigation() ?? '-',
                    count($module->permissions()),
                    $module->enabled() ? 'Ya' : 'Tidak',
                ])->all(),
            );

            return self::SUCCESS;
        }

        foreach ($registry->grouped() as $group => $groupModules) {
            $this->newLine();
            $this->line("<options=bold>{$group}</>");

            foreach ($groupModules as $module) {
                $this->newLine();
                $this->line("  <fg=cyan>{$module->key()}</> <fg=gray>{$module->name()}</>");

                foreach ($module->abilities() as $ability => $label) {
                    $this->line(sprintf(
                        '    <fg=gray>%-30s</> %s',
                        $module->permission($ability),
                        $label,
                    ));
                }
            }
        }

        $this->newLine();

        return self::SUCCESS;
    }
}
