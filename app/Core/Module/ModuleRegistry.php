<?php

declare(strict_types=1);

namespace App\Core\Module;

use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Singleton yang menyimpan semua modul terdaftar dan menyediakan helper query.
 */
final class ModuleRegistry
{
    /** @var array<string, Module> */
    private array $modules = [];

    public function register(Module $module): void
    {
        $key = $module->key();

        if (isset($this->modules[$key])) {
            throw new InvalidArgumentException(
                "Module [{$key}] is already registered by ".$this->modules[$key]::class,
            );
        }

        $this->modules[$key] = $module;
    }

    public function has(string $key): bool
    {
        return isset($this->modules[$key]);
    }

    public function get(string $key): Module
    {
        return $this->modules[$key]
            ?? throw new InvalidArgumentException("Module [{$key}] is not registered.");
    }

    /**
     * @return Collection<string, Module>
     */
    public function all(): Collection
    {
        return collect($this->modules);
    }

    /**
     * @return Collection<string, Module>
     */
    public function enabled(): Collection
    {
        return $this->all()->filter(fn (Module $module): bool => $module->enabled());
    }

    /**
     * Modul yang dikelompokkan berdasarkan group().
     *
     * @return Collection<string, Collection<int, Module>>
     */
    public function grouped(): Collection
    {
        return $this->all()
            ->sortBy([
                fn (Module $module): int => $module->order(),
                fn (Module $module): string => $module->name(),
            ])
            ->groupBy(fn (Module $module): string => $module->group());
    }

    /**
     * @return list<string>
     */
    public function permissions(): array
    {
        return array_values(
            $this->all()
                ->flatMap(fn (Module $module): array => $module->permissions())
                ->all(),
        );
    }
}
