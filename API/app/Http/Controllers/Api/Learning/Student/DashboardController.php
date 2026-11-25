<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Resources\Learning\Site\LessonCardResource;
use App\Http\Resources\Learning\Student\DoneLessonResource;
use App\Services\Learning\MistakeBook;
use App\Services\Learning\Motivation;
use App\Services\Learning\StudentProgress;
use App\Services\Learning\TypingFight;
use App\Services\Learning\WordReviewer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The student's home page: what to learn next, numbers, streak, today's goal, mistakes to practise, words to review, recent lessons. */
class DashboardController extends Controller
{
    use ApiResponses;

    private const RECENT = 5;

    public function __invoke(Request $request, StudentProgress $progress, Motivation $motivation, MistakeBook $mistakes, WordReviewer $words, TypingFight $typingFight): JsonResponse
    {
        $student = $request->user();
        $next = $progress->nextLesson($student);

        return $this->ok([
            'level' => $student->level()->first(['id', 'code', 'name', 'name_km']),
            // false → the dashboard invites the student to take the placement test
            'placement_taken' => $student->placementResults()->exists(),
            'next_lesson' => $next ? new LessonCardResource($next) : null,
            'stats' => $progress->stats($student),
            'streak' => $motivation->streak($student),
            // Today's goal: lessons finished today / lessons to finish each day
            'today' => $motivation->todayGoal($student),
            // Questions in "Practice my mistakes" (0 = the Home tab hides the button)
            'mistakes' => $mistakes->count($student),
            // Saved words to review today (0 = the Home tab hides the button)
            'words_due' => $words->dueCount($student),
            'recent' => DoneLessonResource::collection($progress->doneLessons($student, self::RECENT)),
            // Typing Fight game: my best speed + wins; null = off in Admin → Settings (the Home tab hides the card)
            'typing_fight' => $typingFight->isOn() ? $typingFight->best($student) : null,
        ]);
    }
}
