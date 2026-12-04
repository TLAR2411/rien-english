<?php

namespace App\Services\Learning;

use App\Models\Learning\Certificate;
use App\Models\Learning\Lesson;
use App\Models\Learning\Level;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Level certificates (T39): a student who finished every published lesson of a level
 * gets a certificate for it — once. Only levels with at least one published lesson count.
 */
class CertificateIssuer
{
    /**
     * Each level with published lessons: [{ level, done, total, certificate }],
     * easiest level first.
     */
    public function levels(User $student): Collection
    {
        $counts = Lesson::visible()
            ->join('courses', 'courses.id', '=', 'lessons.course_id')
            ->leftJoin('lesson_progress', fn ($join) => $join
                ->on('lesson_progress.lesson_id', '=', 'lessons.id')
                ->where('lesson_progress.user_id', $student->id))
            ->groupBy('courses.level_id')
            ->selectRaw('courses.level_id, COUNT(*) as total, COUNT(lesson_progress.id) as done')
            ->get()
            ->keyBy('level_id');

        $certificates = $student->certificates()->get()->keyBy('level_id');

        return Level::ordered()->get(['id', 'code', 'name', 'name_km'])
            ->filter(fn (Level $level) => $counts->has($level->id) || $certificates->has($level->id))
            ->map(fn (Level $level) => [
                'level' => $level,
                'done' => (int) ($counts->get($level->id)?->done ?? 0),
                'total' => (int) ($counts->get($level->id)?->total ?? 0),
                'certificate' => $certificates->get($level->id),
            ])
            ->values();
    }

    /** Gives the certificates the student has earned but not received yet. Returns the new ones. */
    public function issueEarned(User $student): Collection
    {
        return $this->levels($student)
            ->filter(fn (array $row) => ! $row['certificate'] && $row['total'] > 0 && $row['done'] >= $row['total'])
            ->map(fn (array $row) => $student->certificates()->firstOrCreate(
                ['level_id' => $row['level']->id],
                ['code' => $this->newCode($row['level']), 'issued_at' => now()],
            )->setRelation('level', $row['level']))
            ->values();
    }

    /** e.g. OLLO-A1-7KQ2MX (unique). Codes made before keep their old start (RIEN-…). */
    private function newCode(Level $level): string
    {
        do {
            $code = $this->codeStart().'-'.Str::upper($level->code).'-'.Str::upper(Str::random(6));
        } while (Certificate::where('code', $code)->exists());

        return $code;
    }

    /** The first part of a code, from the site name: "Ollo" → OLLO (letters only, at most 8). */
    private function codeStart(): string
    {
        $letters = preg_replace('/[^A-Z]/', '', Str::upper(Str::ascii((string) config('app.name'))));

        return substr($letters, 0, 8) ?: 'CERT';
    }
}
