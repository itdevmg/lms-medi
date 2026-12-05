<?php

declare(strict_types=1);

namespace App\Modules\Learning\Http\Controllers;

use App\Modules\Course\Services\CourseService;
use App\Modules\Learning\Enums\MaterialType;
use App\Modules\Learning\Services\ContentVisibility;
use App\Modules\Learning\Services\MaterialService;
use App\Modules\Learning\Services\OutlineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Berkas materi hanya dilayani setelah pemeriksaan hak; materi yang belum terbit hanya untuk pengelola. */
final class MaterialDownloadController extends ContentController
{
    public function __construct(
        CourseService $courses,
        private readonly MaterialService $materials,
        private readonly OutlineService $outline,
        private readonly ContentVisibility $visibility,
    ) {
        parent::__construct($courses);
    }

    public function __invoke(Request $request, int $id): StreamedResponse
    {
        $material = $this->materials->find($id);
        $courseId = $this->materials->courseIdOf($material);
        $manage = $this->authorizeView($courseId);
        $this->guardSequential($manage, $material);
        // 404 bila rantai belum diterbitkan, atau materi lokal dari class yang tidak boleh dilihat pengguna ini
        $this->outline->material($material, $manage, $this->visibility->classIdsFor($request->user(), $this->courses->find($courseId)));

        abort_unless($material->hasFile() && Storage::disk((string) $material->disk)->exists((string) $material->path), 404);

        return Storage::disk((string) $material->disk)->response(
            (string) $material->path,
            $material->original_name,
            ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'],
            $material->type === MaterialType::Pdf ? 'inline' : 'attachment',
        );
    }
}
