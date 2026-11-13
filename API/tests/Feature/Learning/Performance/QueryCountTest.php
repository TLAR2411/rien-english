<?php

namespace Tests\Feature\Learning\Performance;

use App\Models\Learning\AttemptAnswer;
use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonExample;
use App\Models\Learning\LessonProgress;
use App\Models\Learning\LessonWord;
use App\Models\Learning\MistakeReport;
use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use App\Models\Learning\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * T41 — no N+1 queries: the number of database queries of a page must stay the same
 * when there are more lessons, questions and attempts (each list is loaded in one go).
 */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');
        $this->course = Course::factory()->create();
    }

    /** Published lessons with examples, words, a quiz of 3 questions; the student finished each and tried its quiz. */
    private function addLessons(int $count): void
    {
        foreach (range(1, $count) as $i) {
            $lesson = Lesson::factory()->for($this->course)
                ->has(LessonExample::factory()->count(2), 'examples')
                ->has(LessonWord::factory()->count(2), 'words')
                ->create();
            $quiz = Quiz::factory()->for($lesson)->create();
            $questions = Question::factory()->for($quiz)->withOptions(2)->count(3)->create();

            LessonProgress::create(['user_id' => $this->student->id, 'lesson_id' => $lesson->id, 'completed_at' => now()]);
            $attempt = QuizAttempt::create([
                'user_id' => $this->student->id, 'quiz_id' => $quiz->id, 'score' => 2, 'total' => 3,
                'percent' => 67, 'passed' => false, 'started_at' => now()->subMinutes(5), 'finished_at' => now(),
            ]);
            $questions->each(fn (Question $question) => AttemptAnswer::create([
                'quiz_attempt_id' => $attempt->id, 'question_id' => $question->id,
                'answer' => [$question->options->first()->id], 'is_correct' => true,
            ]));
            MistakeReport::create(['lesson_id' => $lesson->id, 'question_id' => $questions->first()->id, 'reason' => 'spelling', 'user_id' => $this->student->id]);
        }
    }

    /** Opened once first: a first visit may save something once (e.g. a new certificate). */
    private function queriesFor(string $url): int
    {
        $this->getJson($url)->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /** Same number of queries with 2 lessons and with 6 lessons. */
    private function assertNoNPlusOne(array $urls, ?User $as = null): void
    {
        if ($as) {
            Passport::actingAs($as);
        }

        $this->addLessons(2);
        $before = array_map(fn ($url) => $this->queriesFor(is_callable($url) ? $url() : $url), $urls);

        $this->addLessons(4);
        foreach ($urls as $index => $url) {
            $url = is_callable($url) ? $url() : $url;
            $this->assertSame($before[$index], $this->queriesFor($url), "N+1 queries in {$url}");
        }
    }

    public function test_public_pages(): void
    {
        $this->assertNoNPlusOne([
            '/api/web/site/home',
            '/api/web/site/levels',
            '/api/web/site/lessons',
            fn () => '/api/web/site/lessons/'.Lesson::latest('id')->value('slug'),
        ]);
    }

    public function test_student_pages(): void
    {
        $this->assertNoNPlusOne([
            '/api/web/student/dashboard',
            '/api/web/student/my-lessons',
            '/api/web/student/progress',
            '/api/web/student/achievements',
            '/api/web/student/quiz-attempts',
            fn () => '/api/web/student/quiz-attempts/'.QuizAttempt::latest('id')->value('id'),
            fn () => '/api/web/student/lessons/'.Lesson::latest('id')->value('slug').'/quiz',
            fn () => '/api/web/site/lessons/'.Lesson::latest('id')->value('slug'),
        ], $this->student);
    }

    public function test_admin_pages(): void
    {
        $this->assertNoNPlusOne([
            '/api/web/admin/dashboard',
            '/api/web/admin/lessons',
            '/api/web/admin/quizzes',
            '/api/web/admin/reports',
            fn () => '/api/web/admin/quizzes/'.Quiz::latest('id')->value('id').'/questions',
        ], $this->userWithRole('admin'));
    }
}
