<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Resources\Learning\Student\CertificateResource;
use App\Services\Learning\CertificateIssuer;
use App\Services\Learning\Motivation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** "My achievements": daily streak, lesson badges, level certificates (T39). */
class AchievementController extends Controller
{
    use ApiResponses;

    public function index(Request $request, Motivation $motivation, CertificateIssuer $certificates): JsonResponse
    {
        $student = $request->user();
        $certificates->issueEarned($student); // e.g. finished a level before certificates existed

        return $this->ok([
            'streak' => $motivation->streak($student),
            'lessons_done' => $student->lessonProgress()->count(),
            'badges' => $motivation->badges($student),
            'levels' => $certificates->levels($student)->map(fn (array $row) => [
                'level' => $row['level']->only(['id', 'code', 'name', 'name_km']),
                'done' => $row['done'],
                'total' => $row['total'],
                'certificate' => $row['certificate'] ? new CertificateResource($row['certificate']) : null,
            ]),
        ]);
    }

    /** One of the student's own certificates, by its code (others → not found). */
    public function certificate(Request $request, string $code): JsonResponse
    {
        $certificate = $request->user()->certificates()->where('code', $code)->with(['level', 'user'])->firstOrFail();

        return $this->ok(new CertificateResource($certificate));
    }
}
