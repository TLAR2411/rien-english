<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\PublishStatus;
use App\Enums\QuestionType;
use App\Models\Learning\Lesson;
use App\Models\Learning\MistakePractice;
use App\Models\Learning\Question;
use App\Models\Learning\QuestionOption;
use App\Models\Learning\Quiz;
use App\Models\Learning\StudentMistake;
use App\Models\User;
use App\Services\Learning\Motivation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T69 — Practice my mistakes: wrong quiz answers come back in a short round, checked on the server. */
class MistakesTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Lesson $lesson;

    private Quiz $quiz;

    private Question $choice;

    private Question $fill;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');

        $this->lesson = Lesson::factory()->create(['slug' => 'to-be', 'title_en' => 'To be']);
        $this->quiz = Quiz::factory()->for($this->lesson)->create();
        $this->choice = $this->question($this->quiz, QuestionType::MultipleChoice, ['am' => true, 'is' => false]);
        $this->fill = $this->question($this->quiz, QuestionType::FillBlank, ["isn't" => true]);
    }

    private function question(Quiz $quiz, QuestionType $type, array $options): Question
    {
        $question = Question::factory()->for($quiz)->create([
            'type' => $type, 'explanation' => 'SECRET EXPLANATION',
        ]);
        foreach ($options as $text => $correct) {
            QuestionOption::factory()->for($question)->create(['text' => $text, 'is_correct' => $correct]);
        }

        return $question->load('options');
    }

    private function optionId(Question $question, string $text): int
    {
        return $question->options->firstWhere('text', $text)->id;
    }

    /** Take the lesson quiz: answers = question_id => answer */
    private function takeQuiz(array $answers): TestResponse
    {
        return $this->postJson("/api/web/student/quizzes/{$this->quiz->id}/submit", [
            'answers' => collect($answers)->map(fn ($answer, $id) => ['question_id' => $id, 'answer' => $answer])->values()->all(),
        ])->assertCreated();
    }

    private function practise(array $answers): TestResponse
    {
        return $this->postJson('/api/web/student/mistakes', [
            'answers' => collect($answers)->map(fn ($answer, $id) => ['question_id' => $id, 'answer' => $answer])->values()->all(),
        ]);
    }

    /** Both quiz questions answered wrong. */
    private function makeTwoMistakes(): void
    {
        $this->takeQuiz([$this->choice->id => $this->optionId($this->choice, 'is'), $this->fill->id => 'is']);
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/web/student/mistakes')->assertUnauthorized();
        $this->postJson('/api/web/student/mistakes', ['answers' => []])->assertUnauthorized();
    }

    public function test_wrong_quiz_answers_go_into_the_list(): void
    {
        Passport::actingAs($this->student);

        $this->takeQuiz([$this->choice->id => $this->optionId($this->choice, 'is'), $this->fill->id => "isn't"]);

        $this->getJson('/api/web/student/mistakes')
            ->assertOk()
            ->assertJsonPath('data.count', 1)
            ->assertJsonCount(1, 'data.questions')
            ->assertJsonPath('data.questions.0.id', $this->choice->id)
            ->assertJsonPath('data.questions.0.lesson.slug', 'to-be');

        $this->getJson('/api/web/student/dashboard')->assertJsonPath('data.mistakes', 1);
    }

    public function test_the_round_never_contains_the_answers(): void
    {
        Passport::actingAs($this->student);
        $this->makeTwoMistakes();

        $json = strtolower($this->getJson('/api/web/student/mistakes')->assertOk()->getContent());

        $this->assertStringNotContainsString('is_correct', $json);
        $this->assertStringNotContainsString('correct', $json);
        $this->assertStringNotContainsString('secret explanation', $json);
        $this->assertStringNotContainsString("isn't", $json);
    }

    public function test_a_right_answer_takes_the_question_out_and_a_wrong_one_keeps_it(): void
    {
        Passport::actingAs($this->student);
        $this->makeTwoMistakes();

        $this->practise([$this->choice->id => $this->optionId($this->choice, 'am'), $this->fill->id => 'nope'])
            ->assertCreated()
            ->assertJsonPath('data.score', 1)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.left', 1)
            // After checking: the correct answers and the explanation
            ->assertJsonPath('data.questions.0.is_correct', true)
            ->assertJsonPath('data.questions.1.is_correct', false)
            ->assertJsonPath('data.questions.1.correct_answers.0', "isn't")
            ->assertJsonPath('data.questions.1.explanation', 'SECRET EXPLANATION')
            ->assertJsonPath('data.questions.1.lesson.slug', 'to-be');

        $this->assertNotNull(StudentMistake::where('question_id', $this->choice->id)->value('fixed_at'));
        $this->assertSame(2, StudentMistake::where('question_id', $this->fill->id)->value('wrong_count'));
        $this->getJson('/api/web/student/mistakes')->assertJsonPath('data.count', 1)
            ->assertJsonPath('data.questions.0.id', $this->fill->id);
    }

    public function test_a_right_answer_in_a_later_quiz_takes_it_out_and_a_new_wrong_one_puts_it_back(): void
    {
        Passport::actingAs($this->student);
        $this->makeTwoMistakes();

        $this->takeQuiz([$this->choice->id => $this->optionId($this->choice, 'am'), $this->fill->id => "isn't"]);
        $this->getJson('/api/web/student/mistakes')->assertJsonPath('data.count', 0);

        $this->takeQuiz([$this->choice->id => $this->optionId($this->choice, 'is'), $this->fill->id => "isn't"]);
        $this->getJson('/api/web/student/mistakes')->assertJsonPath('data.count', 1);
        $this->assertSame(2, StudentMistake::where('question_id', $this->choice->id)->value('wrong_count'));
    }

    public function test_only_my_own_mistakes_can_be_checked(): void
    {
        Passport::actingAs($this->student);
        $this->makeTwoMistakes();

        $other = $this->question($this->quiz, QuestionType::FillBlank, ['are' => true]);
        $this->practise([$other->id => 'are'])->assertUnprocessable()->assertJsonValidationErrors('answers.0.question_id');

        // Another student cannot check this student's mistakes either
        Passport::actingAs($this->userWithRole('student'));
        $this->practise([$this->fill->id => "isn't"])->assertUnprocessable();
        $this->assertNull(StudentMistake::where('question_id', $this->fill->id)->value('fixed_at'));
    }

    public function test_a_picked_option_must_belong_to_the_question(): void
    {
        Passport::actingAs($this->student);
        $this->makeTwoMistakes();

        $this->practise([$this->choice->id => $this->optionId($this->fill, "isn't")])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('answers.0.answer');
    }

    public function test_questions_of_hidden_lessons_are_left_out(): void
    {
        Passport::actingAs($this->student);
        $this->makeTwoMistakes();

        $this->lesson->update(['status' => PublishStatus::Draft]);

        $this->getJson('/api/web/student/mistakes')->assertJsonPath('data.count', 0)->assertJsonCount(0, 'data.questions');
        $this->practise([$this->fill->id => "isn't"])->assertUnprocessable();
    }

    public function test_a_round_has_at_most_the_configured_number_of_questions(): void
    {
        config(['learning.mistakes.per_round' => 1]);
        Passport::actingAs($this->student);
        $this->makeTwoMistakes();

        $this->getJson('/api/web/student/mistakes')->assertJsonPath('data.count', 2)->assertJsonCount(1, 'data.questions');
    }

    public function test_old_quiz_answers_are_added_by_the_migration(): void
    {
        Passport::actingAs($this->student);
        $this->makeTwoMistakes();
        $this->takeQuiz([$this->choice->id => $this->optionId($this->choice, 'am'), $this->fill->id => 'is']);
        StudentMistake::query()->delete(); // as before this task

        $migration = require database_path('migrations/2026_11_21_100001_create_student_mistakes_tables.php');
        (fn () => $this->addOldMistakes())->call($migration);

        $choice = StudentMistake::where('question_id', $this->choice->id)->sole();
        $this->assertNotNull($choice->fixed_at); // right the last time
        $fill = StudentMistake::where('question_id', $this->fill->id)->sole();
        $this->assertNull($fill->fixed_at);
        $this->assertSame(2, $fill->wrong_count);
    }

    public function test_a_practice_round_counts_for_the_streak(): void
    {
        Passport::actingAs($this->student);
        StudentMistake::create([
            'user_id' => $this->student->id, 'question_id' => $this->fill->id, 'last_wrong_at' => now()->subWeek(),
        ]);
        $this->assertSame(0, app(Motivation::class)->streak($this->student)['current']);

        $this->practise([$this->fill->id => "isn't"])->assertCreated()->assertJsonPath('data.left', 0);

        $this->assertSame(1, MistakePractice::sole()->score);
        $this->assertSame(1, app(Motivation::class)->streak($this->student)['current']);
    }
}
