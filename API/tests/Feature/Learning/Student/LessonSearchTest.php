<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\LessonSkill;
use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\Level;
use App\Models\Learning\Quiz;
use App\Models\Learning\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T92 — search in the Learn tab: lessons of every level, by title or summary, optionally one skill. */
class LessonSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $a1;

    private Course $b1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');

        $this->a1 = Course::factory()->for(Level::factory()->create(['code' => 'A1', 'sort_order' => 1]))->create();
        $this->b1 = Course::factory()->for(Level::factory()->create(['code' => 'B1', 'sort_order' => 3]))->create();
    }

    private function lesson(Course $course, string $title, array $extra = []): Lesson
    {
        return Lesson::factory()->for($course)->create(['title_en' => $title, 'summary' => 'Plain text.', ...$extra]);
    }

    private function search(array $query): TestResponse
    {
        return $this->getJson('/api/web/student/lessons/search?'.http_build_query($query));
    }

    private function titles(TestResponse $response): array
    {
        return array_column($response->json('data.lessons'), 'title_en');
    }

    public function test_guests_get_401(): void
    {
        $this->search(['search' => 'greetings'])->assertUnauthorized();
    }

    public function test_finds_lessons_of_every_level_easiest_first(): void
    {
        Passport::actingAs($this->student);
        $this->lesson($this->b1, 'Greetings at work');
        $this->lesson($this->a1, 'Greetings');
        $this->lesson($this->a1, 'Numbers');

        $response = $this->search(['search' => 'greet'])->assertOk()->assertJsonPath('data.more', false);

        $this->assertSame(['Greetings', 'Greetings at work'], $this->titles($response));
        $response->assertJsonPath('data.lessons.0.level.code', 'A1')->assertJsonPath('data.lessons.1.level.code', 'B1');
    }

    public function test_finds_by_khmer_title_and_summary(): void
    {
        Passport::actingAs($this->student);
        $this->lesson($this->a1, 'Family', ['title_km' => 'គ្រួសារ']);
        $this->lesson($this->a1, 'Yesterday', ['summary' => 'Talk about the past tense.']);

        $this->assertSame(['Family'], $this->titles($this->search(['search' => 'គ្រួសារ'])));
        $this->assertSame(['Yesterday'], $this->titles($this->search(['search' => 'past tense'])));
    }

    public function test_one_skill_only(): void
    {
        Passport::actingAs($this->student);
        $this->lesson($this->a1, 'Daily routine', ['skill' => LessonSkill::Grammar]);
        $this->lesson($this->a1, 'Daily routine listening', ['skill' => LessonSkill::Listening]);

        $response = $this->search(['search' => 'daily', 'skill' => 'listening']);

        $this->assertSame(['Daily routine listening'], $this->titles($response));
        $response->assertJsonPath('data.lessons.0.skill', 'listening');
    }

    public function test_draft_lessons_are_hidden(): void
    {
        Passport::actingAs($this->student);
        $this->lesson($this->a1, 'Weather');
        $this->lesson($this->a1, 'Weather words', ['status' => 'draft']);
        Lesson::factory()->for(Course::factory()->for(Level::factory())->draft())->create(['title_en' => 'Weather report']);

        $this->assertSame(['Weather'], $this->titles($this->search(['search' => 'weather'])));
    }

    public function test_shows_done_and_best_score_of_this_student(): void
    {
        Passport::actingAs($this->student);
        $done = $this->lesson($this->a1, 'Colors');
        $this->lesson($this->a1, 'Colors and shapes');
        $this->student->lessonProgress()->create(['lesson_id' => $done->id, 'completed_at' => now()]);
        $quiz = Quiz::factory()->for($done)->create();
        QuizAttempt::create([
            'user_id' => $this->student->id, 'quiz_id' => $quiz->id, 'score' => 8, 'total' => 10,
            'percent' => 80, 'passed' => true, 'started_at' => now(), 'finished_at' => now(),
        ]);

        // Another student's progress is not mine
        $other = $this->userWithRole('student');
        $other->lessonProgress()->create(['lesson_id' => $done->id + 1, 'completed_at' => now()]);

        $this->search(['search' => 'colors'])
            ->assertJsonPath('data.lessons.0.best_percent', 80)
            ->assertJsonPath('data.lessons.1.completed_at', null)
            ->assertJsonPath('data.lessons.1.best_percent', null);
        $this->assertNotNull($this->search(['search' => 'colors'])->json('data.lessons.0.completed_at'));
    }

    public function test_percent_and_underscore_are_plain_letters(): void
    {
        Passport::actingAs($this->student);
        $this->lesson($this->a1, 'Animals');
        $this->lesson($this->a1, '100% sure');

        $this->assertSame(['100% sure'], $this->titles($this->search(['search' => '0%'])));
        $this->assertSame([], $this->titles($this->search(['search' => '__'])));
    }

    public function test_many_results_say_there_are_more(): void
    {
        Passport::actingAs($this->student);
        foreach (range(1, 31) as $n) {
            $this->lesson($this->a1, "Story {$n}");
        }

        $this->search(['search' => 'story'])->assertJsonCount(30, 'data.lessons')->assertJsonPath('data.more', true);
    }

    public function test_bad_searches_are_refused(): void
    {
        Passport::actingAs($this->student);

        $this->search([])->assertUnprocessable()->assertJsonValidationErrors('search');
        $this->search(['search' => 'a'])->assertUnprocessable()->assertJsonValidationErrors('search');
        $this->search(['search' => 'greetings', 'skill' => 'cooking'])->assertUnprocessable()->assertJsonValidationErrors('skill');
    }
}
