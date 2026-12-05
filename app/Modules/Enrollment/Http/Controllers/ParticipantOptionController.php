<?php

declare(strict_types=1);

namespace App\Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ClassRoom\Services\ClassRoomService;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Services\ParticipantEligibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Pencarian peserta yang memenuhi syarat untuk satu class (peran, organisasi, cabang, dan cakupan pemanggil). */
final class ParticipantOptionController extends Controller
{
    public function __construct(
        private readonly ParticipantEligibility $eligibility,
        private readonly ClassRoomService $classes,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $class = $this->classes->find($request->integer('class_id'));
        Gate::authorize('manageClass', [Enrollment::class, $class]);

        return response()->json($this->eligibility->search($class, trim($request->string('q')->value())));
    }
}
