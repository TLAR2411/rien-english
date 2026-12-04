<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\QuestionType;
use App\Models\Learning\PlacementQuestion;
use App\Models\User;
use Database\Seeders\Learning\LevelSeeder;
use Database\Seeders\Learning\PlacementTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T38: placement test — questions without answers, graded on the server, suggested level saved. */
class PlacementTestTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seed([LevelSeeder::class, PlacementTestSeeder::class]);

        $this->student = $this->userWithRole('student');
    }

    public function test_student_gets_20_questions_easy_to_hard_without_answers(): void
    {
        Passport::actingAs($this->student);

        $response = $this->getJson('/api/web/student/placement')
            ->assertOk()
            ->assertJsonCount(20, 'data.questions')
            ->assertJsonPath('data.result', null);

        $this->assertStringNotContainsString('is_correct', $response->getContent());
        $this->assertSame('I ___ a student.', $response->json('data.questions.0.prompt')); // A1 first
        $this->assertSame(
            'You ___ wear a helmet on a motorbike. It is the law.', // B1 last
            $response->json('data.questions.19.prompt'),
        );
    }

    public function test_a1_right_and_a2_wrong_suggests_a2_and_saves_it(): void
    {
        Passport::actingAs($this->student);

        $this->postJson('/api/web/student/placement', ['answers' => $this->answers(rightLevels: ['A1'])])
            ->assertCreated()
            ->assertJsonPath('data.level.code', 'A2')
            ->assertJsonPath('data.score', 7)
            ->assertJsonPath('data.total', 20)
            ->assertJsonPath('data.levels.0.code', 'A1')
            ->assertJsonPath('data.levels.0.passed', true)
            ->assertJsonPath('data.levels.1.passed', false);

        $this->assertSame('A2', $this->student->fresh()->level->code);

        $this->getJson('/api/web/student/placement')->assertJsonPath('data.result.level.code', 'A2');
        $this->getJson('/api/web/student/dashboard')
            ->assertJsonPath('data.placement_taken', true)
            ->assertJsonPath('data.level.code', 'A2');
    }

    public function test_all_right_suggests_the_next_level_and_nothing_right_suggests_a1(): void
    {
        Passport::actingAs($this->student);

        $this->postJson('/api/web/student/placement', ['answers' => $this->answers(rightLevels: ['A1', 'A2', 'B1'])])
            ->assertJsonPath('data.level.code', 'B2')
            ->assertJsonPath('data.score', 20);

        $this->postJson('/api/web/student/placement', ['answers' => []])
            ->assertJsonPath('data.level.code', 'A1')
            ->assertJsonPath('data.score', 0);
        $this->assertSame('A1', $this->student->fresh()->level->code);
    }

    public function test_placement_does_not_count_as_a_quiz(): void
    {
        Passport::actingAs($this->student);
        $this->getJson('/api/web/student/dashboard')->assertJsonPath('data.placement_taken', false);

        $this->postJson('/api/web/student/placement', ['answers' => $this->answers(rightLevels: ['A1'])])->assertCreated();

        $this->assertSame(0, $this->student->quizAttempts()->count());
    }

    public function test_answers_must_belong_to_the_test(): void
    {
        Passport::actingAs($this->student);
        [$first, $second] = PlacementQuestion::with('options')->ordered()->take(2)->get();

        $this->postJson('/api/web/student/placement', ['answers' => [
            ['question_id' => $first->id, 'answer' => $second->options->first()->id], // option of another question
        ]])->assertJsonValidationErrors('answers.0.answer');

        $this->postJson('/api/web/student/placement', ['answers' => [['question_id' => 999999, 'answer' => 'x']]])
            ->assertJsonValidationErrors('answers.0.question_id');
    }

    public function test_needs_a_logged_in_student(): void
    {
        $this->getJson('/api/web/student/placement')->assertUnauthorized();
        $this->postJson('/api/web/student/placement', ['answers' => []])->assertUnauthorized();
    }

    public function test_no_questions_means_not_found(): void
    {
        PlacementQuestion::query()->delete();
        Passport::actingAs($this->student);

        $this->getJson('/api/web/student/placement')->assertNotFound();
        $this->postJson('/api/web/student/placement', ['answers' => []])->assertNotFound();
    }

    /** Right answers for the questions of these levels, wrong answers for the others. */
    private function answers(array $rightLevels): array
    {
        return PlacementQuestion::with(['options', 'level'])->get()->map(function (PlacementQuestion $question) use ($rightLevels) {
            $right = in_array($question->level->code, $rightLevels, true);
            $option = $question->options->firstWhere('is_correct', $right);

            $answer = match (true) {
                $question->type->isChoice() => $option?->id ?? $question->options->first()->id,
                $question->type === QuestionType::WordOrder => $right ? explode(' ', $option->text) : ['wrong'],
                default => $right ? $option->text : 'wrong',
            };

            return ['question_id' => $question->id, 'answer' => $answer];
        })->all();
    }
}
