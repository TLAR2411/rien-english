<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\Level;
use App\Models\Learning\Quiz;
use App\Models\Learning\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T51 — the Learn tab: a level's lessons as a path (done, current, then the rest). */
class LearningPathTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Level $a1;

    private Level $a2;

    /** @var array<int, Lesson> */
    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');

        $this->a1 = Level::factory()->create(['code' => 'A1', 'sort_order' => 1]);
        $this->a2 = Level::factory()->create(['code' => 'A2', 'sort_order' => 2]);
        Level::factory()->create(['code' => 'B1', 'sort_order' => 3]); // no lessons: never listed

        $course = Course::factory()->for($this->a1)->create();
        $this->lessons = Lesson::factory()->count(3)->for($course)->sequence(
            ['slug' => 'one', 'sort_order' => 1, 'skill' => 'grammar'],
            ['slug' => 'two', 'sort_order' => 2, 'skill' => 'vocabulary'],
            ['slug' => 'three', 'sort_order' => 3, 'skill' => 'reading'],
        )->create()->all();
        Lesson::factory()->draft()->for($course)->create(['slug' => 'draft', 'sort_order' => 4]);
        Lesson::factory()->for(Course::factory()->for($this->a2))->create(['slug' => 'a2-lesson']);
    }

    public function test_needs_login(): void
    {
        $this->getJson('/api/web/student/path')->assertUnauthorized();
    }

    public function test_the_path_shows_done_current_and_todo_in_learning_order(): void
    {
        Passport::actingAs($this->student);
        $this->student->lessonProgress()->create(['lesson_id' => $this->lessons[0]->id, 'completed_at' => now()]);
        $quiz = Quiz::factory()->for($this->lessons[0])->create();
        QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $quiz->id, 'percent' => 90, 'passed' => true]);

        $this->getJson('/api/web/student/path')
            ->assertOk()
            ->assertJsonPath('data.level.code', 'A1') // no level chosen: the first level with lessons
            ->assertJsonCount(2, 'data.levels') // B1 has no lessons
            ->assertJsonPath('data.levels.0.lessons_count', 3)
            ->assertJsonPath('data.done', 1)
            ->assertJsonPath('data.total', 3) // the draft is not on the path
            ->assertJsonPath('data.lessons.0.slug', 'one')
            ->assertJsonPath('data.lessons.0.state', 'done')
            ->assertJsonPath('data.lessons.0.best_percent', 90)
            ->assertJsonPath('data.lessons.0.passed', true)
            ->assertJsonPath('data.lessons.1.state', 'current')
            ->assertJsonPath('data.lessons.1.skill', 'vocabulary')
            ->assertJsonPath('data.lessons.2.state', 'todo')
            ->assertJsonPath('data.lessons.2.passed', null);
    }

    public function test_it_shows_the_students_level_or_the_level_asked_for(): void
    {
        Passport::actingAs($this->student);
        $this->student->forceFill(['level_id' => $this->a2->id])->save();

        $this->getJson('/api/web/student/path')
            ->assertJsonPath('data.level.code', 'A2')
            ->assertJsonPath('data.lessons.0.slug', 'a2-lesson')
            ->assertJsonPath('data.lessons.0.state', 'current');

        $this->getJson('/api/web/student/path?level=A1')->assertJsonPath('data.level.code', 'A1');
        $this->getJson('/api/web/student/path?level=ZZ')->assertUnprocessable();
    }

    public function test_no_lessons_at_all_gives_an_empty_path(): void
    {
        Lesson::query()->delete();
        Passport::actingAs($this->student);

        $this->getJson('/api/web/student/path')
            ->assertOk()
            ->assertJsonPath('data.level', null)
            ->assertJsonCount(0, 'data.lessons');
    }
}
