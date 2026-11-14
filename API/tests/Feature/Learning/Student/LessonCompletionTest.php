<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\Level;
use App\Models\Learning\Question;
use App\Models\Learning\QuestionOption;
use App\Models\Learning\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T50 — a lesson is done by itself when its practice is finished; "Next lesson" on the Done step. */
class LessonCompletionTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $a1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');
        $this->a1 = Course::factory()->for(Level::factory()->state(['code' => 'A1', 'sort_order' => 1]))->create();
    }

    private function isDone(Lesson $lesson): bool
    {
        return $this->student->lessonProgress()->where('lesson_id', $lesson->id)->exists();
    }

    /** A lesson with a one-question quiz (pass score 70): returns [lesson, question, right option id, wrong option id]. */
    private function lessonWithQuiz(array $attributes = []): array
    {
        $lesson = Lesson::factory()->for($this->a1)->create($attributes);
        $quiz = Quiz::factory()->for($lesson)->create(['pass_score' => 70]);
        $question = Question::factory()->for($quiz)->create();
        $right = QuestionOption::factory()->for($question)->create(['text' => 'am', 'is_correct' => true]);
        $wrong = QuestionOption::factory()->for($question)->create(['text' => 'is', 'is_correct' => false]);

        return [$lesson, $quiz, $question, $right->id, $wrong->id];
    }

    private function submit(Quiz $quiz, Question $question, int $optionId): \Illuminate\Testing\TestResponse
    {
        return $this->postJson("/api/web/student/quizzes/{$quiz->id}/submit", [
            'answers' => [['question_id' => $question->id, 'answer' => $optionId]],
        ]);
    }

    public function test_passing_the_quiz_finishes_the_lesson(): void
    {
        Passport::actingAs($this->student);
        [$lesson, $quiz, $question, $right] = $this->lessonWithQuiz();

        $this->submit($quiz, $question, $right)
            ->assertCreated()
            ->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.completion.is_new', true)
            ->assertJsonPath('data.completion.streak', 1);

        $this->assertTrue($this->isDone($lesson));

        // Passing again keeps the first date and celebrates nothing new
        $this->submit($quiz, $question, $right)->assertJsonPath('data.completion.is_new', false);
    }

    public function test_a_quiz_not_passed_does_not_finish_the_lesson(): void
    {
        Passport::actingAs($this->student);
        [$lesson, $quiz, $question, , $wrong] = $this->lessonWithQuiz();

        $this->submit($quiz, $question, $wrong)
            ->assertCreated()
            ->assertJsonPath('data.passed', false)
            ->assertJsonPath('data.completion', null);

        $this->assertFalse($this->isDone($lesson));
    }

    public function test_sending_a_writing_finishes_a_writing_lesson(): void
    {
        Passport::actingAs($this->student);
        $lesson = Lesson::factory()->for($this->a1)->create([
            'skill' => 'writing', 'slug' => 'about-me', 'writing_prompt' => 'Write about you.', 'min_words' => 3, 'max_words' => 50,
        ]);

        $this->postJson('/api/web/student/lessons/about-me/writing', ['text' => 'I am a student in Phnom Penh.'])
            ->assertCreated()
            ->assertJsonPath('data.completion.is_new', true);

        $this->assertTrue($this->isDone($lesson));
    }

    public function test_the_matching_game_finishes_a_vocabulary_lesson_only_without_a_quiz(): void
    {
        Passport::actingAs($this->student);
        $noQuiz = Lesson::factory()->for($this->a1)->create(['skill' => 'vocabulary', 'slug' => 'colours']);
        [$withQuiz] = $this->lessonWithQuiz(['skill' => 'vocabulary', 'slug' => 'family']);

        foreach ([$noQuiz, $withQuiz] as $lesson) {
            $words = collect(['red', 'blue', 'green'])->map(fn ($word) => LessonWord::factory()->for($lesson)->create(['word' => $word]));
            $game = $this->getJson("/api/web/student/lessons/{$lesson->slug}/matching")->assertOk()->json('data');
            // Any pairs are fine here: finishing does not depend on the score
            $pairs = collect($game['words'])->values()->map(fn ($word, $i) => ['word_id' => $word['id'], 'token' => $game['meanings'][$i]['token']])->all();
            $this->postJson("/api/web/student/lessons/{$lesson->slug}/matching", ['pairs' => $pairs])->assertCreated();
        }

        $this->assertTrue($this->isDone($noQuiz));
        $this->assertFalse($this->isDone($withQuiz)); // its quiz finishes it
    }

    public function test_next_lesson_is_the_first_unfinished_one_after_this_lesson_in_the_same_level(): void
    {
        Passport::actingAs($this->student);
        [$first, $second, $third] = Lesson::factory()->count(3)->for($this->a1)->sequence(
            ['slug' => 'one', 'sort_order' => 1], ['slug' => 'two', 'sort_order' => 2], ['slug' => 'three', 'sort_order' => 3],
        )->create()->all();
        Lesson::factory()->draft()->for($this->a1)->create(['sort_order' => 4]); // drafts never come next
        $a2 = Course::factory()->for(Level::factory()->state(['code' => 'A2', 'sort_order' => 2]))->create();
        Lesson::factory()->for($a2)->create(['slug' => 'other-level']); // another level never comes next

        $this->getJson('/api/web/student/lessons/one/next')->assertOk()->assertJsonPath('data.next_lesson.slug', 'two');

        $this->student->lessonProgress()->create(['lesson_id' => $second->id, 'completed_at' => now()]);
        $this->getJson('/api/web/student/lessons/one/next')->assertJsonPath('data.next_lesson.slug', 'three');

        // Nothing left after it: the first unfinished lesson before it
        $this->getJson('/api/web/student/lessons/three/next')->assertJsonPath('data.next_lesson.slug', 'one');

        $this->student->lessonProgress()->create(['lesson_id' => $first->id, 'completed_at' => now()]);
        $this->student->lessonProgress()->create(['lesson_id' => $third->id, 'completed_at' => now()]);
        $this->getJson('/api/web/student/lessons/three/next')->assertJsonPath('data.next_lesson', null);
    }

    public function test_next_lesson_needs_login_and_a_published_lesson(): void
    {
        $draft = Lesson::factory()->draft()->for($this->a1)->create(['slug' => 'secret']);
        $this->getJson('/api/web/student/lessons/secret/next')->assertUnauthorized();

        Passport::actingAs($this->student);
        $this->getJson("/api/web/student/lessons/{$draft->slug}/next")->assertNotFound();
    }
}
