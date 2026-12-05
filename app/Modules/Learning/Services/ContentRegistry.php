<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** Memetakan jenis item rute (modules/lessons/materials) ke service-nya, agar aksi urut/terbit tidak diduplikasi. */
final class ContentRegistry
{
    public function __construct(
        private readonly ModuleService $modules,
        private readonly LessonService $lessons,
        private readonly MaterialService $materials,
    ) {}

    /**
     * @return array{0: OutlineItemService, 1: Model, 2: int} service, item, course pemilik
     */
    public function resolve(string $type, int $id): array
    {
        $service = match ($type) {
            'modules' => $this->modules,
            'lessons' => $this->lessons,
            'materials' => $this->materials,
            default => throw new InvalidArgumentException("Jenis item tidak dikenal: {$type}"),
        };
        $item = $service->find($id);

        return [$service, $item, $service->courseIdOf($item)];
    }
}
