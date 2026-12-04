<?php

namespace Tests\Feature\Learning\Admin;

use App\Models\Learning\Lesson;
use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use App\Models\Learning\QuizAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuizBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Passport::actingAs($this->userWithRole('teacher'));
    }

    private function makeQuiz(): Quiz
    {
        $lesson = Lesson::factory()->create();
        $this->putJson("/api/web/admin/lessons/{$lesson->id}/quiz", ['title' => 'Quiz: to be', 'pass_score' => 70])->assertOk();

        return $lesson->quiz;
    }

    /** One valid question of each type. */
    public static function questions(): array
    {
        $q = fn (string $type, string $prompt, array $options) => [[
            'type' => $type, 'prompt' => $prompt, 'points' => 1,
            'explanation' => 'Because …', 'explanation_km' => 'ព្រោះ …', 'options' => $options,
        ]];

        return [
            'multiple choice' => $q('multiple_choice', 'She ___ a teacher.', [
                ['text' => 'is', 'is_correct' => true], ['text' => 'am', 'is_correct' => false], ['text' => 'are', 'is_correct' => false],
            ]),
            'true / false' => $q('true_false', '"I is happy" is correct.', [
                ['text' => 'True', 'is_correct' => false], ['text' => 'False', 'is_correct' => true],
            ]),
            'fill blank' => $q('fill_blank', 'They ___ students.', [['text' => 'are'], ['text' => "'re"]]),
            'word order' => $q('word_order', 'Put the words in order.', [['text' => 'I am from Cambodia.']]),
            'find error' => $q('find_error', 'He are my brother.', [
                ['text' => 'He', 'is_correct' => false], ['text' => 'are', 'is_correct' => true], ['text' => 'my brother', 'is_correct' => false],
            ]),
        ];
    }

    public function test_teacher_creates_a_quiz_for_a_lesson_only_once(): void
    {
        $quiz = $this->makeQuiz();

        $this->putJson("/api/web/admin/lessons/{$quiz->lesson_id}/quiz", ['title' => 'Renamed', 'pass_score' => 80, 'time_limit_minutes' => 10])->assertOk();

        $this->assertSame(1, Quiz::count());
        $this->assertSame(80, $quiz->fresh()->pass_score);
    }

    #[DataProvider('questions')]
    public function test_each_question_type_can_be_saved(array $question): void
    {
        $quiz = $this->makeQuiz();

        $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", $question)
            ->assertCreated()
            ->assertJsonPath('data.type', $question['type'])
            ->assertJsonCount(count($question['options']), 'data.options');
    }

    public function test_typed_answers_are_all_accepted_answers(): void
    {
        $quiz = $this->makeQuiz();

        $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", self::questions()['fill blank'][0])->assertCreated();

        $this->assertSame([true, true], Question::first()->options->pluck('is_correct')->all());
    }

    public function test_teacher_builds_a_10_question_quiz_with_mixed_types(): void
    {
        $quiz = $this->makeQuiz();

        foreach (array_merge(array_values(self::questions()), array_values(self::questions())) as [$question]) {
            $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", $question)->assertCreated();
        }

        $saved = $this->getJson("/api/web/admin/lessons/{$quiz->lesson_id}/quiz")->assertOk()->json('data.questions');
        $this->assertCount(10, $saved);
        $this->assertCount(5, array_unique(array_column($saved, 'type')));
        $this->assertSame(range(1, 10), array_column($saved, 'sort_order'));
    }

    /** "Make questions from examples" (WEB utils/examplesToQuestions.js) sends these shapes. */
    public function test_questions_made_from_examples_can_be_saved(): void
    {
        $quiz = $this->makeQuiz();
        $drafts = [
            ['type' => 'fill_blank', 'prompt' => 'She ___ in a bank.', 'explanation' => '', 'explanation_km' => 'នាងធ្វើការនៅធនាគារ។',
                'points' => 1, 'options' => [['text' => 'works', 'is_correct' => true]]],
            ['type' => 'word_order', 'prompt' => 'Put the words in order: ពួកគេផឹកកាហ្វេរាល់ថ្ងៃ។', 'explanation' => '', 'explanation_km' => 'ពួកគេផឹកកាហ្វេរាល់ថ្ងៃ។',
                'points' => 1, 'options' => [['text' => 'They drink coffee every day.', 'is_correct' => true]]],
        ];

        foreach ($drafts as $draft) {
            $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", $draft)->assertCreated();
        }

        $saved = Question::with('options')->orderBy('sort_order')->get();
        $this->assertSame(['fill_blank', 'word_order'], $saved->pluck('type')->map->value->all());
        $this->assertSame('works', $saved[0]->options->first()->text);
        $this->assertSame('នាងធ្វើការនៅធនាគារ។', $saved[0]->explanation_km);
        $this->assertSame('They drink coffee every day.', $saved[1]->options->first()->text);
    }

    /** "Paste many" with tags (WEB utils/pasteQuestions.js) sends these shapes: one paste, mixed types. */
    public function test_pasted_questions_of_every_type_can_be_saved(): void
    {
        $quiz = $this->makeQuiz();
        $q = fn (string $type, string $prompt, array $options, string $explanation = '', string $km = '') => [
            'type' => $type, 'prompt' => $prompt, 'explanation' => $explanation, 'explanation_km' => $km, 'points' => 1,
            'options' => array_map(fn ($o) => ['text' => $o[0], 'is_correct' => $o[1]], $options),
        ];
        $pasted = [
            $q('multiple_choice', 'She ___ in a bank.', [['work', false], ['works', true], ['working', false]], 'He, she, it + verb-s.'),
            $q('true_false', 'She is a teacher.', [['True', true], ['False', false]]),
            $q('fill_blank', 'She ___ in a bank.', [['works', true], ['is working', true]]),
            $q('word_order', 'Put the words in order.', [['She works in a bank.', true]]),
            $q('find_error', 'She go to school every day.', [['She', false], ['go', true], ['to', false], ['school', false], ['every', false], ['day.', false]],
                'go → goes. He, she, it + verb-s.', 'he, she, it + កិរិយាស័ព្ទ + s'),
        ];

        foreach ($pasted as $question) {
            $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", $question)->assertCreated();
        }

        $saved = Question::with('options')->orderBy('sort_order')->get();
        $this->assertSame(['multiple_choice', 'true_false', 'fill_blank', 'word_order', 'find_error'], $saved->pluck('type')->map->value->all());
        $this->assertSame('go', $saved[4]->options->firstWhere('is_correct', true)->text);
        $this->assertSame('he, she, it + កិរិយាស័ព្ទ + s', $saved[4]->explanation_km);
    }

    /** Smart types (WEB quiz/smartTypes.js): word order = sentence + hint prompt, find the error = one part per word. */
    public function test_smart_type_questions_can_be_saved(): void
    {
        $quiz = $this->makeQuiz();

        $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", [
            'type' => 'word_order', 'prompt' => 'Put the words in order.', 'points' => 1,
            'options' => [['text' => 'Every day I walk to school.', 'is_correct' => true], ['text' => 'I walk to school every day.', 'is_correct' => true]],
        ])->assertCreated()->assertJsonCount(2, 'data.options');

        $words = ['He', 'are', 'my', 'older', 'brother.'];
        $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", [
            'type' => 'find_error', 'prompt' => implode(' ', $words), 'points' => 1,
            'options' => array_map(fn ($word) => ['text' => $word, 'is_correct' => $word === 'are'], $words),
        ])->assertCreated();

        $parts = Question::where('type', 'find_error')->first()->options;
        $this->assertSame($words, $parts->pluck('text')->all());
        $this->assertSame('are', $parts->firstWhere('is_correct', true)->text);
    }

    public function test_choice_question_needs_exactly_one_correct_answer(): void
    {
        $quiz = $this->makeQuiz();
        $question = self::questions()['multiple choice'][0];
        $question['options'][1]['is_correct'] = true;

        $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", $question)
            ->assertUnprocessable()->assertJsonValidationErrors('options');
    }

    public function test_question_needs_enough_options_for_its_type(): void
    {
        $quiz = $this->makeQuiz();
        $question = [...self::questions()['true / false'][0], 'options' => [['text' => 'True', 'is_correct' => true]]];

        $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", $question)
            ->assertUnprocessable()->assertJsonValidationErrors('options');
    }

    public function test_editing_a_question_replaces_its_options(): void
    {
        $quiz = $this->makeQuiz();
        $id = $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", self::questions()['multiple choice'][0])->json('data.id');

        $this->putJson("/api/web/admin/questions/{$id}", self::questions()['true / false'][0])->assertOk();

        $this->assertSame(['True', 'False'], Question::find($id)->options->pluck('text')->all());
    }

    /** Auto-save in the builder (T67) sends the open card again after each pause in typing. */
    public function test_auto_save_many_times_keeps_one_question_with_the_latest_answers(): void
    {
        $quiz = $this->makeQuiz();
        $question = self::questions()['multiple choice'][0];
        $id = $this->postJson("/api/web/admin/quizzes/{$quiz->id}/questions", $question)->json('data.id');

        foreach (['She ___ a nurse.', 'She ___ a doctor.', 'She ___ a teacher now.'] as $prompt) {
            $this->putJson("/api/web/admin/questions/{$id}", [...$question, 'prompt' => $prompt])->assertOk();
        }

        $this->assertSame(1, Question::count());
        $this->assertSame('She ___ a teacher now.', Question::find($id)->prompt);
        $this->assertSame(3, Question::find($id)->options()->count());
    }

    public function test_questions_can_be_reordered_and_deleted(): void
    {
        $quiz = $this->makeQuiz();
        [$a, $b] = Question::factory()->for($quiz)->withOptions()->count(2)->create()->all();

        $this->patchJson("/api/web/admin/questions/{$b->id}/move", ['direction' => 'up'])->assertOk();
        $this->assertSame([$b->id, $a->id], $quiz->questions()->pluck('id')->all());

        $this->deleteJson("/api/web/admin/questions/{$a->id}")->assertOk();
        $this->assertSame(0, $a->options()->count());
    }

    /** Drag to reorder in the builder (T68): the question goes to a place, the others move along. */
    public function test_question_can_be_dragged_to_a_place(): void
    {
        $quiz = $this->makeQuiz();
        [$a, $b, $c, $d] = Question::factory()->for($quiz)->withOptions()->count(4)->create()->all();

        $this->patchJson("/api/web/admin/questions/{$d->id}/move", ['position' => 2])->assertOk();
        $this->assertSame([$a->id, $d->id, $b->id, $c->id], $quiz->questions()->pluck('id')->all());

        $this->patchJson("/api/web/admin/questions/{$a->id}/move", ['position' => 99])->assertOk();
        $this->assertSame([$d->id, $b->id, $c->id, $a->id], $quiz->questions()->pluck('id')->all());
        $this->assertSame([1, 2, 3, 4], $quiz->questions()->pluck('sort_order')->all());
    }

    public function test_move_needs_a_direction_or_a_place(): void
    {
        $question = Question::factory()->for($this->makeQuiz())->create();

        $this->patchJson("/api/web/admin/questions/{$question->id}/move", [])->assertUnprocessable();
        $this->patchJson("/api/web/admin/questions/{$question->id}/move", ['position' => 0])->assertUnprocessable();
        $this->patchJson("/api/web/admin/questions/{$question->id}/move", ['direction' => 'left'])->assertUnprocessable();
    }

    public function test_questions_table_lists_questions_with_answers(): void
    {
        $quiz = $this->makeQuiz();
        Question::factory()->for($quiz)->withOptions()->count(3)->create();

        $this->getJson("/api/web/admin/quizzes/{$quiz->id}/questions?limit=2")
            ->assertOk()
            ->assertJsonCount(2, 'data.data')
            ->assertJsonPath('data.meta.total', 3)
            ->assertJsonPath('data.data.0.options.0.is_correct', true);
    }

    public function test_quiz_list_shows_question_counts(): void
    {
        $quiz = $this->makeQuiz();
        Question::factory()->for($quiz)->count(3)->create();

        $this->getJson('/api/web/admin/quizzes')
            ->assertOk()
            ->assertJsonPath('data.data.0.questions_count', 3)
            ->assertJsonPath('data.data.0.lesson.id', $quiz->lesson_id);
    }

    public function test_quiz_taken_by_students_cannot_be_deleted(): void
    {
        $quiz = $this->makeQuiz();
        $empty = Quiz::factory()->create();
        QuizAttempt::create(['user_id' => $this->userWithRole('student')->id, 'quiz_id' => $quiz->id]);

        $this->deleteJson("/api/web/admin/lessons/{$quiz->lesson_id}/quiz")->assertUnprocessable();
        $this->deleteJson("/api/web/admin/lessons/{$empty->lesson_id}/quiz")->assertOk();
    }

    public function test_student_cannot_open_the_quiz_builder(): void
    {
        $quiz = Quiz::factory()->create();
        Passport::actingAs($this->userWithRole('student'));

        $this->getJson("/api/web/admin/lessons/{$quiz->lesson_id}/quiz")->assertForbidden();
    }
}
