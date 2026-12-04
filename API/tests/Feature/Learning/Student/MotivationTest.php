<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\QuestionType;
use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\Level;
use App\Models\Learning\Question;
use App\Models\Learning\QuestionOption;
use App\Models\Learning\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T39: daily streak, lesson badges, level certificates. */
class MotivationTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    /** @var array<int, Lesson> published A1 lessons */
    private array $lessons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();

        $a1 = Course::factory()->for(Level::factory()->state(['code' => 'A1', 'name' => 'Beginner', 'sort_order' => 1]))->create();
        $this->lessons = Lesson::factory()->count(3)->for($a1)->create()->all();
        Lesson::factory()->draft()->for($a1)->create(); // drafts do not count for the certificate

        $this->student = $this->userWithRole('student');
        $this->student->forceFill(['name_en' => 'Sokha Chan'])->save();
        Passport::actingAs($this->student);
    }

    public function test_streak_updates_after_a_lesson_and_a_quiz(): void
    {
        $this->travelTo(now()->subDays(2)->setTime(9, 0));
        $this->complete($this->lessons[0])->assertJsonPath('data.streak', 1);

        $this->travelTo(now()->addDay());
        $this->takeQuiz($this->lessons[1]);
        $this->getJson('/api/web/student/dashboard')
            ->assertJsonPath('data.streak.current', 2)
            ->assertJsonPath('data.streak.today_done', true);

        $this->travelTo(now()->addDay());
        $this->getJson('/api/web/student/dashboard')
            ->assertJsonPath('data.streak.current', 2) // today not done yet: the streak still counts
            ->assertJsonPath('data.streak.today_done', false);

        // Passing the quiz already finished lesson 1 (T50): finish another lesson today
        $this->complete($this->lessons[2])->assertJsonPath('data.streak', 3);
        $this->getJson('/api/web/student/dashboard')
            ->assertJsonPath('data.streak.current', 3)
            ->assertJsonPath('data.streak.best', 3)
            ->assertJsonPath('data.streak.week.6.active', true)
            ->assertJsonPath('data.streak.week.3.active', false);
    }

    public function test_a_missed_day_starts_the_streak_again_but_keeps_the_best(): void
    {
        $this->travelTo(now()->subDays(5));
        $this->complete($this->lessons[0]);
        $this->travelTo(now()->addDay());
        $this->complete($this->lessons[1]);

        $this->travelTo(now()->addDays(4)); // 3 days without learning
        $this->getJson('/api/web/student/achievements')
            ->assertJsonPath('data.streak.current', 0)
            ->assertJsonPath('data.streak.best', 2);

        $this->complete($this->lessons[2])->assertJsonPath('data.streak', 1);
    }

    public function test_lesson_badges(): void
    {
        $this->complete($this->lessons[0])->assertJsonPath('data.new_badge', 1);
        $this->complete($this->lessons[0])->assertJsonPath('data.new_badge', null); // done again: nothing new
        $this->complete($this->lessons[1])->assertJsonPath('data.new_badge', null);

        $this->getJson('/api/web/student/achievements')
            ->assertOk()
            ->assertJsonPath('data.lessons_done', 2)
            ->assertJsonPath('data.badges.0.lessons', 1)
            ->assertJsonPath('data.badges.0.earned', true)
            ->assertJsonPath('data.badges.1.lessons', 5)
            ->assertJsonPath('data.badges.1.earned', false)
            ->assertJsonPath('data.badges.1.earned_at', null);
    }

    public function test_finishing_every_published_lesson_of_a_level_gives_one_certificate(): void
    {
        config(['app.name' => 'Ollo']);
        $this->complete($this->lessons[0])->assertJsonCount(0, 'data.new_certificates');
        $this->complete($this->lessons[1]);
        $this->getJson('/api/web/student/achievements')
            ->assertJsonPath('data.levels.0.level.code', 'A1')
            ->assertJsonPath('data.levels.0.done', 2)
            ->assertJsonPath('data.levels.0.total', 3)
            ->assertJsonPath('data.levels.0.certificate', null);

        $code = $this->complete($this->lessons[2])
            ->assertJsonPath('data.new_certificates.0.level.code', 'A1')
            ->json('data.new_certificates.0.code');
        $this->assertStringStartsWith('OLLO-A1-', $code);

        $this->complete($this->lessons[2])->assertJsonCount(0, 'data.new_certificates');
        $this->assertSame(1, $this->student->certificates()->count());

        // A new lesson later does not take the certificate away
        Lesson::factory()->for($this->lessons[0]->course)->create();
        $this->getJson('/api/web/student/achievements')->assertJsonPath('data.levels.0.certificate.code', $code);

        $this->getJson("/api/web/student/certificates/{$code}")
            ->assertOk()
            ->assertJsonPath('data.student.name_en', 'Sokha Chan')
            ->assertJsonPath('data.level.name', 'Beginner');
    }

    public function test_the_certificate_code_starts_with_the_site_name(): void
    {
        // Only the letters of APP_NAME, at most 8: a new name needs no code change
        config(['app.name' => 'Learning English 2']);
        foreach ($this->lessons as $lesson) {
            $this->complete($lesson);
        }

        $this->assertStringStartsWith('LEARNING-A1-', $this->student->certificates()->value('code'));
    }

    public function test_a_student_sees_only_their_own_certificates(): void
    {
        foreach ($this->lessons as $lesson) {
            $this->complete($lesson);
        }
        $code = $this->student->certificates()->value('code');

        Passport::actingAs($this->userWithRole('student'));
        $this->getJson("/api/web/student/certificates/{$code}")->assertNotFound();
    }

    public function test_todays_goal_counts_only_lessons_finished_today(): void
    {
        config(['learning.motivation.daily_goal' => 2]);

        $this->travelTo(now()->subDay());
        $this->complete($this->lessons[0]); // yesterday: does not count today
        $this->travelBack();

        $this->getJson('/api/web/student/dashboard')
            ->assertJsonPath('data.today.done', 0)
            ->assertJsonPath('data.today.goal', 2);

        $this->complete($this->lessons[1]);
        $this->getJson('/api/web/student/dashboard')->assertJsonPath('data.today.done', 1);
    }

    public function test_needs_login(): void
    {
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/web/student/achievements')->assertUnauthorized();
    }

    private function complete(Lesson $lesson)
    {
        return $this->postJson("/api/web/student/lessons/{$lesson->id}/complete")->assertOk();
    }

    private function takeQuiz(Lesson $lesson): void
    {
        $quiz = Quiz::factory()->for($lesson)->create();
        $question = Question::factory()->for($quiz)->create(['type' => QuestionType::FillBlank]);
        QuestionOption::factory()->for($question)->create(['text' => 'am', 'is_correct' => true]);

        $this->postJson("/api/web/student/quizzes/{$quiz->id}/submit", [
            'answers' => [['question_id' => $question->id, 'answer' => 'am']],
        ])->assertCreated();
    }
}
