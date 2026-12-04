<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\QuestionType;
use App\Models\Core\Setting;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use App\Models\Learning\StudentMistake;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T91 — the Practice tab: counts of what is waiting in each practice. */
class PracticeTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 09:00:00');
        $this->seedRoles();
        $this->student = $this->userWithRole('student');
        $this->lesson = Lesson::factory()->create();
    }

    private function saveWord(Lesson $lesson, string $dueAt): void
    {
        $word = LessonWord::factory()->for($lesson)->create();
        $this->student->savedWords()->create(['lesson_word_id' => $word->id, 'due_at' => $dueAt]);
    }

    private function mistake(Lesson $lesson, ?string $fixedAt = null): void
    {
        $quiz = $lesson->quiz()->first() ?? Quiz::factory()->for($lesson)->create();
        $question = Question::factory()->for($quiz)->create(['type' => QuestionType::MultipleChoice]);
        StudentMistake::create([
            'user_id' => $this->student->id, 'question_id' => $question->id,
            'wrong_count' => 1, 'last_wrong_at' => now(), 'fixed_at' => $fixedAt,
        ]);
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/web/student/practice')->assertUnauthorized();
    }

    public function test_a_new_student_has_nothing_waiting(): void
    {
        Passport::actingAs($this->student);

        $this->getJson('/api/web/student/practice')
            ->assertOk()
            ->assertJsonPath('data.words_due', 0)
            ->assertJsonPath('data.words_saved', 0)
            ->assertJsonPath('data.mistakes', 0)
            ->assertJsonPath('data.typing_fight.games', 0);
    }

    public function test_counts_what_is_waiting(): void
    {
        Passport::actingAs($this->student);

        $this->saveWord($this->lesson, '2026-12-01'); // due today
        $this->saveWord($this->lesson, '2026-11-28'); // late: due too
        $this->saveWord($this->lesson, '2026-12-05'); // later

        $this->mistake($this->lesson);
        $this->mistake($this->lesson);
        $this->mistake($this->lesson, fixedAt: '2026-11-30 10:00:00'); // fixed: not counted

        // Words and mistakes of a hidden (draft) lesson are not counted
        $draft = Lesson::factory()->create(['status' => 'draft']);
        $this->saveWord($draft, '2026-12-01');
        $this->mistake($draft);

        // Another student's words and mistakes are not mine
        $other = $this->userWithRole('student');
        $otherWord = LessonWord::factory()->for($this->lesson)->create();
        $other->savedWords()->create(['lesson_word_id' => $otherWord->id, 'due_at' => '2026-12-01']);

        $this->getJson('/api/web/student/practice')
            ->assertOk()
            ->assertJsonPath('data.words_due', 2)
            ->assertJsonPath('data.words_saved', 3)
            ->assertJsonPath('data.mistakes', 2);
    }

    public function test_the_game_is_hidden_when_turned_off(): void
    {
        Passport::actingAs($this->student);
        Setting::where('key', 'typing_fight_enabled')->update(['value' => '0']);

        $this->getJson('/api/web/student/practice')->assertOk()->assertJsonPath('data.typing_fight', null);
    }
}
