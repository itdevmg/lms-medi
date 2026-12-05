<?php

declare(strict_types=1);

namespace App\Core\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

#[Signature('make:module {name : Nama modul dalam format StudlyCase, contoh: Course atau Enrollment} {--group=General : Nama grup modul di menu sidebar}')]
#[Description('Scaffold modul baru yang ramping: Module, Route, Controller, Service, dan halaman Index (tanpa folder kosong)')]
final class MakeModuleCommand extends Command
{
    public function handle(Filesystem $files): int
    {
        $studly = Str::studly($this->argument('name'));
        $key = Str::kebab($studly);
        $path = app_path("Modules/{$studly}");

        if ($files->isDirectory($path)) {
            $this->components->error("Module [{$studly}] sudah ada di app/Modules/{$studly}.");

            return self::FAILURE;
        }

        // Lean Directory: hanya berkas yang berisi kode aktif. Model, Policy, FormRequest, migration, dan factory
        // ditambahkan oleh pengembang saat dibutuhkan (lihat skill new-module), bukan folder kosong.
        $files->ensureDirectoryExists("{$path}/Routes");
        $files->ensureDirectoryExists("{$path}/Http/Controllers");
        $files->ensureDirectoryExists("{$path}/Services");
        $files->put("{$path}/Module.php", $this->moduleClass($studly, $key));
        $files->put("{$path}/Routes/web.php", $this->routesWebFile($studly, $key));
        $files->put("{$path}/Http/Controllers/{$studly}Controller.php", $this->controllerClass($studly));
        $files->put("{$path}/Services/{$studly}Service.php", $this->serviceClass($studly));

        $frontend = resource_path('js/modules/'.$key);
        $files->ensureDirectoryExists("{$frontend}/pages");
        $files->ensureDirectoryExists("{$frontend}/types");
        $files->put("{$frontend}/types/index.ts", $this->frontendTypesFile($studly));
        $files->put("{$frontend}/pages/Index.tsx", $this->frontendIndexPage($studly, $key));

        $this->components->info("Modul [{$studly}] berhasil dibuat!");
        $this->line("  <fg=gray>backend :</> app/Modules/{$studly}");
        $this->line("  <fg=gray>frontend:</> resources/js/modules/{$key}");
        $this->newLine();

        return self::SUCCESS;
    }

    private function moduleClass(string $studly, string $key): string
    {
        $name = Str::headline($studly);
        $group = $this->option('group');

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\Modules\\{$studly};

        use App\Core\Module\Module as BaseModule;

        final class Module extends BaseModule
        {
            public function key(): string
            {
                return '{$key}';
            }

            public function name(): string
            {
                return '{$name}';
            }

            public function description(): string
            {
                return 'Manajemen {$name}';
            }

            public function group(): string
            {
                return '{$group}';
            }

            public function navigation(): ?string
            {
                return '/admin/{$key}';
            }

            public function abilities(): array
            {
                return [
                    'view' => 'Lihat {$name}',
                    'create' => 'Tambah {$name}',
                    'update' => 'Ubah {$name}',
                    'delete' => 'Hapus {$name}',
                ];
            }
        }

        PHP;
    }

    private function routesWebFile(string $studly, string $key): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        use App\Modules\\{$studly}\Http\Controllers\\{$studly}Controller;
        use Illuminate\Support\Facades\Route;

        /*
         * {$studly} module — Authenticated Web Routes
         */

        Route::middleware('auth')->prefix('admin/{$key}')->name('admin.{$key}.')->group(function (): void {
            Route::get('/', [{$studly}Controller::class, 'index'])->middleware('permission:{$key}.view')->name('index');
        });

        PHP;
    }

    private function controllerClass(string $studly): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\Modules\\{$studly}\Http\Controllers;

        use App\Http\Controllers\Controller;
        use App\Modules\\{$studly}\Services\\{$studly}Service;
        use Inertia\Inertia;
        use Inertia\Response;

        final class {$studly}Controller extends Controller
        {
            public function __construct(
                private readonly {$studly}Service \$service,
            ) {}

            public function index(): Response
            {
                return Inertia::render('{$studly}/Index', [
                    'items' => \$this->service->list(),
                ]);
            }
        }

        PHP;
    }

    private function serviceClass(string $studly): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\Modules\\{$studly}\Services;

        final class {$studly}Service
        {
            /**
             * Query murni (CQS): tanpa side-effect. Ganti dengan query Eloquent saat Model dibuat.
             *
             * @return list<array<string, mixed>>
             */
            public function list(): array
            {
                return [];
            }
        }

        PHP;
    }

    private function frontendTypesFile(string $studly): string
    {
        return <<<TS
        export interface {$studly}Item {
            id: number;
        }

        export interface {$studly}IndexProps {
            items: {$studly}Item[];
        }
        TS;
    }

    private function frontendIndexPage(string $studly, string $key): string
    {
        return <<<TSX
        import AppLayout from '@/core/layouts/authenticated-layout';
        import type { {$studly}IndexProps } from '../types';

        export default function Index({ items }: {$studly}IndexProps) {
            return (
                <AppLayout title="{$studly}" breadcrumbs={[{ label: '{$studly}' }]}>
                    <p className="text-sm text-muted-foreground">
                        {items.length} data. Gunakan DataTable dari @/core/components/table/data-table.
                    </p>
                </AppLayout>
            );
        }
        TSX;
    }
}
