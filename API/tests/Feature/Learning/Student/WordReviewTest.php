<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\PublishStatus;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\SavedWord;
use App\Models\Learning\WordReview;
use App\Models\User;
use App\Services\Learning\Motivation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T71 — daily word review: saved words come back on their day; knew it → later, forgot → tomorrow. */
class WordReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Lesson $lesson;

    private LessonWord $word;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-21 09:00:00');
        $this->seedRoles();
        $this->student = $this->userWithRole('student');

        $this->lesson = Lesson::factory()->create();
        $this->word = LessonWord::factory()->for($this->lesson)->create(['word' => 'harvest']);
    }

    private function save(LessonWord $word, ?string $dueAt = '2026-11-21'): SavedWord
    {
        return $this->student->savedWords()->create(['lesson_word_id' => $word->id, 'due_at' => $dueAt]);
    }

    private function answer(bool $knew, ?LessonWord $word = null): TestResponse
    {
        return $this->postJson('/api/web/student/words/'.($word ?? $this->word)->id.'/review', ['knew' => $knew]);
    }

    private function dueAt(): string
    {
        return SavedWord::where('lesson_word_id', $this->word->id)->sole()->due_at->toDateString();
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/web/student/words/review')->assertUnauthorized();
        $this->answer(true)->assertUnauthorized();
    }

    public function test_a_new_word_comes_back_tomorrow(): void
    {
        Passport::actingAs($this->student);

        $this->postJson('/api/web/student/words', ['lesson_word_id' => $this->word->id])
            ->assertCreated()->assertJsonPath('data.due_at', '2026-11-22');

        $this->getJson('/api/web/student/words/review')
            ->assertOk()
            ->assertJsonPath('data.due_count', 0)
            ->assertJsonPath('data.next_due_at', '2026-11-22')
            ->assertJsonCount(0, 'data.words');

        $this->travelTo('2026-11-22 08:00:00');
        $this->getJson('/api/web/student/words/review')
            ->assertJsonPath('data.due_count', 1)
            ->assertJsonPath('data.words.0.word', 'harvest');
        $this->getJson('/api/web/student/dashboard')->assertJsonPath('data.words_due', 1);
    }

    public function test_knew_it_waits_longer_each_time(): void
    {
        Passport::actingAs($this->student);
        $this->save($this->word);

        $expected = ['2026-11-22', '2026-11-25', '2026-12-02', '2026-12-16', '2027-01-15', '2027-02-14'];
        foreach ($expected as $day) {
            $this->answer(true)->assertOk()->assertJsonPath('data.word.due_at', $day)->assertJsonPath('data.due_count', 0);
            $this->assertSame($day, $this->dueAt());
            $this->travelTo("{$day} 09:00:00");
        }
    }

    public function test_forgot_brings_it_back_tomorrow_and_starts_again(): void
    {
        Passport::actingAs($this->student);
        $this->save($this->word);

        $this->answer(true);                       // → 1 day
        $this->travelTo('2026-11-22 09:00:00');
        $this->answer(true);                       // → 3 days
        $this->travelTo('2026-11-25 09:00:00');

        $this->answer(false)->assertOk()->assertJsonPath('data.word.due_at', '2026-11-26');

        $this->travelTo('2026-11-26 09:00:00');
        $this->answer(true)->assertJsonPath('data.word.due_at', '2026-11-27'); // starts again at 1 day
    }

    public function test_a_word_not_due_yet_cannot_be_answered(): void
    {
        Passport::actingAs($this->student);
        $this->save($this->word);

        $this->answer(true)->assertOk();
        $this->answer(true)->assertUnprocessable()->assertJsonValidationErrors('knew');

        $this->assertSame('2026-11-22', $this->dueAt());
        $this->assertSame(1, WordReview::count());
    }

    public function test_only_my_own_saved_words_can_be_reviewed(): void
    {
        Passport::actingAs($this->student);
        $this->answer(true)->assertNotFound(); // not saved

        $this->save($this->word);
        Passport::actingAs($this->userWithRole('student'));
        $this->answer(true)->assertNotFound();
        $this->getJson('/api/web/student/words/review')->assertJsonPath('data.due_count', 0);
    }

    public function test_answers_must_be_yes_or_no(): void
    {
        Passport::actingAs($this->student);
        $this->save($this->word);

        $this->postJson("/api/web/student/words/{$this->word->id}/review", [])->assertUnprocessable();
        $this->postJson("/api/web/student/words/{$this->word->id}/review", ['knew' => 'maybe'])->assertUnprocessable();
    }

    public function test_missed_days_stay_due_and_the_oldest_come_first(): void
    {
        Passport::actingAs($this->student);
        $newer = LessonWord::factory()->for($this->lesson)->create(['word' => 'plough']);
        $this->save($newer, '2026-11-20');
        $this->save($this->word, '2026-11-15');
        $this->save(LessonWord::factory()->for($this->lesson)->create(), '2026-11-28'); // later

        $this->getJson('/api/web/student/words/review')
            ->assertJsonPath('data.due_count', 2)
            ->assertJsonPath('data.words.0.word', 'harvest')
            ->assertJsonPath('data.words.1.word', 'plough');
    }

    public function test_words_of_hidden_lessons_are_not_reviewed(): void
    {
        Passport::actingAs($this->student);
        $this->save($this->word);
        $this->lesson->update(['status' => PublishStatus::Draft]);

        $this->getJson('/api/web/student/words/review')->assertJsonPath('data.due_count', 0);
        $this->answer(true)->assertNotFound();
    }

    public function test_one_day_has_at_most_the_configured_number_of_words(): void
    {
        config(['learning.words.review_per_day' => 1]);
        Passport::actingAs($this->student);
        $this->save($this->word);
        $this->save(LessonWord::factory()->for($this->lesson)->create());

        $this->getJson('/api/web/student/words/review')->assertJsonPath('data.due_count', 2)->assertJsonCount(1, 'data.words');
    }

    public function test_a_review_counts_for_the_streak(): void
    {
        Passport::actingAs($this->student);
        $this->save($this->word);
        $this->assertSame(0, app(Motivation::class)->streak($this->student)['current']);

        $this->answer(false)->assertOk();

        $this->assertSame(1, app(Motivation::class)->streak($this->student)['current']);
    }
}
