<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Http\Requests\MoveRequest;
use App\Modules\Learning\Http\Requests\PublishRequest;
use App\Modules\Learning\Services\ContentRegistry;
use Illuminate\Http\RedirectResponse;

/** Pindah urutan dan terbit/tarik untuk modul, lesson, dan materi (satu implementasi untuk ketiganya). */
final class ItemOrderController extends ContentController
{
    public function __construct(
        CourseService $courses,
        private readonly ContentRegistry $registry,
    ) {
        parent::__construct($courses);
    }

    public function move(MoveRequest $request, string $type, int $id): RedirectResponse
    {
        [$service, $item, $courseId] = $this->registry->resolve($type, $id);
        $this->authorizeItem($courseId, $service->classIdOf($item));
        $service->move($item, $request->string('direction')->value(), $request->user());

        return back();
    }

    public function publish(PublishRequest $request, string $type, int $id): RedirectResponse
    {
        [$service, $item, $courseId] = $this->registry->resolve($type, $id);
        $this->authorizeItem($courseId, $service->classIdOf($item));
        $service->setPublished($item, $request->boolean('published'), $request->user());

        return back();
    }
}
