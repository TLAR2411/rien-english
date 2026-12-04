<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\LessonSkill;
use App\Enums\PublishStatus;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonWord;
use App\Models\Learning\SavedWord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T70 — My words: a student saves lesson words with ⭐ and sees them in one list. */
class SavedWordsTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Lesson $lesson;

    private LessonWord $word;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');

        $this->lesson = Lesson::factory()->create(['skill' => LessonSkill::Vocabulary, 'slug' => 'farm-words']);
        $this->word = LessonWord::factory()->for($this->lesson)->create([
            'word' => 'rice field', 'meaning_km' => 'វាលស្រែ', 'example' => 'The rice field is green.',
        ]);
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/web/student/words')->assertUnauthorized();
        $this->postJson('/api/web/student/words', ['lesson_word_id' => $this->word->id])->assertUnauthorized();
        $this->deleteJson("/api/web/student/words/{$this->word->id}")->assertUnauthorized();
    }

    public function test_staff_cannot_save_words(): void
    {
        Passport::actingAs($this->userWithRole('teacher'));

        $this->postJson('/api/web/student/words', ['lesson_word_id' => $this->word->id])->assertForbidden();
    }

    public function test_a_student_saves_a_word_and_sees_it_in_my_words(): void
    {
        Passport::actingAs($this->student);

        $this->postJson('/api/web/student/words', ['lesson_word_id' => $this->word->id])
            ->assertCreated()
            ->assertJsonPath('data.id', $this->word->id)
            ->assertJsonPath('data.word', 'rice field');

        $this->getJson('/api/web/student/words')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.word', 'rice field')
            ->assertJsonPath('data.0.meaning_km', 'វាលស្រែ')
            ->assertJsonPath('data.0.example', 'The rice field is green.')
            ->assertJsonPath('data.0.lesson.slug', 'farm-words');

        $this->getJson('/api/web/student/words/ids')->assertOk()->assertJsonPath('data', [$this->word->id]);
    }

    public function test_saving_twice_keeps_one_row(): void
    {
        Passport::actingAs($this->student);

        $this->postJson('/api/web/student/words', ['lesson_word_id' => $this->word->id])->assertCreated();
        $this->postJson('/api/web/student/words', ['lesson_word_id' => $this->word->id])->assertCreated();

        $this->assertSame(1, SavedWord::count());
    }

    public function test_a_student_removes_a_word(): void
    {
        Passport::actingAs($this->student);
        $this->student->savedWords()->create(['lesson_word_id' => $this->word->id]);

        $this->deleteJson("/api/web/student/words/{$this->word->id}")->assertOk();
        $this->deleteJson("/api/web/student/words/{$this->word->id}")->assertOk(); // already gone: fine

        $this->assertSame(0, SavedWord::count());
    }

    public function test_students_only_see_and_remove_their_own_words(): void
    {
        $this->student->savedWords()->create(['lesson_word_id' => $this->word->id]);

        Passport::actingAs($this->userWithRole('student'));
        $this->getJson('/api/web/student/words')->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson("/api/web/student/words/{$this->word->id}")->assertOk();

        $this->assertSame(1, SavedWord::count());
    }

    public function test_words_of_hidden_lessons_cannot_be_saved_and_are_not_listed(): void
    {
        Passport::actingAs($this->student);
        $this->student->savedWords()->create(['lesson_word_id' => $this->word->id]);
        $draftWord = LessonWord::factory()->for(Lesson::factory()->draft())->create();

        $this->postJson('/api/web/student/words', ['lesson_word_id' => $draftWord->id])
            ->assertUnprocessable()->assertJsonValidationErrors('lesson_word_id');

        $this->lesson->update(['status' => PublishStatus::Draft]);
        $this->getJson('/api/web/student/words')->assertJsonCount(0, 'data');
        $this->getJson('/api/web/student/words/ids')->assertJsonPath('data', []);
    }

    public function test_a_student_can_save_only_the_configured_number_of_words(): void
    {
        config(['learning.words.max_saved' => 1]);
        Passport::actingAs($this->student);
        $this->student->savedWords()->create(['lesson_word_id' => $this->word->id]);
        $other = LessonWord::factory()->for($this->lesson)->create();

        $this->postJson('/api/web/student/words', ['lesson_word_id' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('lesson_word_id');
        // Saving the same word again is still fine
        $this->postJson('/api/web/student/words', ['lesson_word_id' => $this->word->id])->assertCreated();
    }

    public function test_a_missing_word_is_rejected(): void
    {
        Passport::actingAs($this->student);

        $this->postJson('/api/web/student/words', ['lesson_word_id' => 999999])->assertUnprocessable();
        $this->postJson('/api/web/student/words', [])->assertUnprocessable();
        $this->deleteJson('/api/web/student/words/999999')->assertNotFound();
    }
}
