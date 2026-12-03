<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\QuestionType;
use App\Models\Core\Setting;
use App\Models\Learning\Lesson;
use App\Models\Learning\Question;
use App\Models\Learning\QuestionOption;
use App\Models\Learning\Quiz;
use App\Models\Learning\QuizAnswerCheck;
use App\Models\Learning\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T89 — check each quiz answer right away; the first check counts. */
class QuizCheckTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Quiz $quiz;

    private Question $choice;

    private Question $fillBlank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');

        $lesson = Lesson::factory()->create(['slug' => 'to-be']);
        $this->quiz = Quiz::factory()->for($lesson)->create(['pass_score' => 70]);

        $this->choice = $this->question(QuestionType::MultipleChoice, ['am' => true, 'is' => false, 'are' => false]);
        $this->fillBlank = $this->question(QuestionType::FillBlank, ["isn't" => true]);
    }

    private function question(QuestionType $type, array $options): Question
    {
        $question = Question::factory()->for($this->quiz)->create([
            'type' => $type, 'explanation' => "SECRET EXPLANATION {$type->value}",
        ]);
        foreach ($options as $text => $correct) {
            QuestionOption::factory()->for($question)->create(['text' => $text, 'is_correct' => $correct]);
        }

        return $question->load('options');
    }

    private function optionId(string $text): int
    {
        return $this->choice->options->firstWhere('text', $text)->id;
    }

    private function check(Question $question, mixed $answer): TestResponse
    {
        return $this->postJson("/api/web/student/quizzes/{$this->quiz->id}/check", [
            'question_id' => $question->id,
            'answer' => $answer,
        ]);
    }

    private function submit(array $answers): TestResponse
    {
        $rows = collect($answers)->map(fn ($answer, $id) => ['question_id' => $id, 'answer' => $answer])->values()->all();

        return $this->postJson("/api/web/student/quizzes/{$this->quiz->id}/submit", ['answers' => $rows]);
    }

    public function test_guests_get_401(): void
    {
        $this->check($this->choice, 1)->assertUnauthorized();
    }

    public function test_a_right_answer_is_checked_with_the_explanation(): void
    {
        Passport::actingAs($this->student);

        $this->check($this->choice, $this->optionId('am'))
            ->assertOk()
            ->assertJsonPath('data.id', $this->choice->id)
            ->assertJsonPath('data.is_correct', true)
            ->assertJsonPath('data.correct_option_id', $this->optionId('am'))
            ->assertJsonPath('data.explanation', 'SECRET EXPLANATION multiple_choice');
    }

    public function test_a_wrong_answer_shows_the_right_one(): void
    {
        Passport::actingAs($this->student);

        $this->check($this->fillBlank, 'is not')
            ->assertOk()
            ->assertJsonPath('data.is_correct', false)
            ->assertJsonPath('data.your_answer', 'is not')
            ->assertJsonPath('data.correct_answers', ["isn't"]);
    }

    public function test_the_first_check_is_locked(): void
    {
        Passport::actingAs($this->student);

        $this->check($this->choice, $this->optionId('is'))->assertJsonPath('data.is_correct', false);

        // Now they know the answer — checking again does not change it
        $this->check($this->choice, $this->optionId('am'))
            ->assertOk()
            ->assertJsonPath('data.is_correct', false)
            ->assertJsonPath('data.your_answer', $this->optionId('is'));

        $this->assertSame(1, QuizAnswerCheck::count());
    }

    public function test_submit_scores_the_checked_answer_not_the_new_one(): void
    {
        Passport::actingAs($this->student);

        $this->check($this->choice, $this->optionId('is')); // wrong, locked

        $this->submit([
            $this->choice->id => $this->optionId('am'), // changed to the right one: ignored
            $this->fillBlank->id => "isn't",
        ])
            ->assertCreated()
            ->assertJsonPath('data.score', 1)
            ->assertJsonPath('data.percent', 50);

        $answer = QuizAttempt::sole()->answers()->where('question_id', $this->choice->id)->sole();
        $this->assertFalse($answer->is_correct);
        $this->assertSame($this->optionId('is'), $answer->answer);

        // The next try starts fresh
        $this->assertSame(0, QuizAnswerCheck::count());
    }

    public function test_a_checked_answer_counts_even_if_the_browser_does_not_send_it(): void
    {
        Passport::actingAs($this->student);

        $this->check($this->choice, $this->optionId('am'));

        $this->submit([$this->fillBlank->id => "isn't"])
            ->assertCreated()
            ->assertJsonPath('data.score', 2)
            ->assertJsonPath('data.passed', true);
    }

    public function test_the_quiz_shows_the_answers_already_checked(): void
    {
        Passport::actingAs($this->student);

        $this->getJson('/api/web/student/lessons/to-be/quiz')
            ->assertOk()
            ->assertJsonPath('data.check_each', true)
            ->assertJsonCount(0, 'data.checks');

        $this->check($this->choice, $this->optionId('am'));

        $response = $this->getJson('/api/web/student/lessons/to-be/quiz')
            ->assertJsonCount(1, 'data.checks')
            ->assertJsonPath('data.checks.0.id', $this->choice->id)
            ->assertJsonPath('data.checks.0.is_correct', true);

        // The question not checked yet still has no answer in the reply
        $this->assertStringNotContainsString("isn't", $response->getContent());
        $this->assertStringNotContainsString('SECRET EXPLANATION fill_blank', $response->getContent());
    }

    public function test_checks_are_kept_per_student(): void
    {
        Passport::actingAs($this->student);
        $this->check($this->choice, $this->optionId('is'));

        $other = $this->userWithRole('student');
        Passport::actingAs($other);

        $this->check($this->choice, $this->optionId('am'))->assertJsonPath('data.is_correct', true);
        $this->getJson('/api/web/student/lessons/to-be/quiz')->assertJsonCount(1, 'data.checks');
    }

    public function test_bad_checks_are_refused(): void
    {
        Passport::actingAs($this->student);

        $otherQuiz = Quiz::factory()->for(Lesson::factory())->create();
        $otherQuestion = Question::factory()->for($otherQuiz)->create(['type' => QuestionType::MultipleChoice]);
        $otherOption = QuestionOption::factory()->for($otherQuestion)->create(['is_correct' => true]);

        $this->check($otherQuestion, $otherOption->id)->assertUnprocessable()->assertJsonValidationErrors('question_id');
        $this->check($this->choice, $otherOption->id)->assertUnprocessable()->assertJsonValidationErrors('answer');
        $this->check($this->fillBlank, '')->assertUnprocessable()->assertJsonValidationErrors('answer');

        $this->assertSame(0, QuizAnswerCheck::count());
    }

    public function test_a_draft_lesson_quiz_cannot_be_checked(): void
    {
        Passport::actingAs($this->student);
        $this->quiz->lesson->update(['status' => 'draft']);

        $this->check($this->choice, $this->optionId('am'))->assertNotFound();
    }

    public function test_the_admin_can_turn_checking_off(): void
    {
        Passport::actingAs($this->student);
        Setting::where('key', 'quiz_check_each_answer')->update(['value' => '0']);

        $this->getJson('/api/web/student/lessons/to-be/quiz')->assertJsonPath('data.check_each', false);
        $this->check($this->choice, $this->optionId('am'))->assertForbidden();

        // The old way still works: all answers at the end
        $this->submit([$this->choice->id => $this->optionId('am'), $this->fillBlank->id => "isn't"])
            ->assertCreated()
            ->assertJsonPath('data.percent', 100);
    }

    /** QA: a teacher saving the question again (e.g. fixing a typo) keeps the option ids, so a checked right answer stays right. */
    public function test_editing_a_question_keeps_a_checked_answer_right(): void
    {
        Passport::actingAs($this->student);
        $am = $this->optionId('am');
        $this->check($this->choice, $am)->assertOk()->assertJsonPath('data.is_correct', true);

        Passport::actingAs($this->userWithRole('teacher'));
        $this->putJson("/api/web/admin/questions/{$this->choice->id}", [
            'type' => 'multiple_choice', 'prompt' => 'I ___ a student. (typo fixed)', 'points' => 1,
            'options' => [['text' => 'am', 'is_correct' => true], ['text' => 'is', 'is_correct' => false], ['text' => 'are', 'is_correct' => false]],
        ])->assertOk();
        $this->assertTrue($this->choice->options()->whereKey($am)->exists(), 'the right option keeps its id');

        Passport::actingAs($this->student);
        $this->submit([$this->choice->id => $am])->assertCreated()->assertJsonPath('data.score', 1);
    }
}
