<?php

namespace Tests\Feature\Learning\Admin;

use App\Models\Learning\Level;
use App\Models\Learning\SpeakingAttempt;
use App\Models\Learning\SpeakingSentence;
use Database\Seeders\Learning\SpeakingSentenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T97 — Admin → Speaking: the sentences students practise saying (admin + teacher). */
class SpeakingSentenceAdminTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/admin/speaking-sentences';

    private Level $a1;

    private Level $a2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->a1 = Level::factory()->create(['code' => 'A1', 'sort_order' => 1]);
        $this->a2 = Level::factory()->create(['code' => 'A2', 'sort_order' => 2]);
        Passport::actingAs($this->userWithRole('teacher'));
    }

    private function sentence(array $overrides = []): array
    {
        return ['level_id' => $this->a1->id, 'text' => 'I like mangoes.', 'meaning_km' => 'ខ្ញុំចូលចិត្តស្វាយ។', 'is_active' => true, ...$overrides];
    }

    public function test_starter_sentences_are_made_for_the_levels_that_exist(): void
    {
        (new SpeakingSentenceSeeder)->run();

        $this->assertSame(count(SpeakingSentenceSeeder::SENTENCES['A1']), SpeakingSentence::where('level_id', $this->a1->id)->count());
        $this->assertSame(count(SpeakingSentenceSeeder::SENTENCES['A2']), SpeakingSentence::where('level_id', $this->a2->id)->count());
        $this->assertSame(0, SpeakingSentence::whereNull('level_id')->count()); // no B1 level here: skipped
        SpeakingSentence::all()->each(function (SpeakingSentence $s) {
            $this->assertMatchesRegularExpression(\App\Http\Requests\Learning\SpeakingSentenceRequest::TEXT_PATTERN, $s->text);
            $this->assertNotEmpty($s->meaning_km);
        });

        // Run again: nothing is added twice
        $count = SpeakingSentence::count();
        (new SpeakingSentenceSeeder)->run();
        $this->assertSame($count, SpeakingSentence::count());
    }

    public function test_a_teacher_adds_edits_moves_and_deletes_sentences(): void
    {
        $id = $this->postJson(self::URL, $this->sentence(['text' => '  I like   mangoes. ']))
            ->assertCreated()
            ->assertJsonPath('data.text', 'I like mangoes.')
            ->assertJsonPath('data.level.code', 'A1')
            ->json('data.id');
        $second = $this->postJson(self::URL, $this->sentence(['text' => 'My dog is small.']))->assertCreated()->json('data.id');

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.data.0.text', 'I like mangoes.')
            ->assertJsonPath('data.data.0.attempts_count', 0)
            ->assertJsonPath('data.data.1.text', 'My dog is small.');

        $this->patchJson(self::URL."/{$second}/move", ['direction' => 'up'])->assertOk();
        $this->getJson(self::URL)->assertJsonPath('data.data.0.id', $second);

        $this->putJson(self::URL."/{$id}", $this->sentence(['text' => 'I don’t like durian.', 'level_id' => $this->a2->id, 'is_active' => false]))
            ->assertOk()
            ->assertJsonPath('data.text', "I don't like durian.")
            ->assertJsonPath('data.level.code', 'A2')
            ->assertJsonPath('data.is_active', false);

        $this->getJson(self::URL.'?filter[level_id]='.$this->a2->id)->assertJsonCount(1, 'data.data');

        $this->deleteJson(self::URL."/{$id}")->assertOk();
        $this->assertDatabaseMissing('speaking_sentences', ['id' => $id]);
    }

    public function test_the_list_shows_how_students_did(): void
    {
        $sentence = SpeakingSentence::create(['level_id' => $this->a1->id, 'text' => 'Good morning.']);
        $student = $this->userWithRole('student');
        foreach ([60, 81] as $score) {
            SpeakingAttempt::create(['user_id' => $student->id, 'speaking_sentence_id' => $sentence->id, 'score' => $score, 'accuracy' => $score, 'fluency' => $score, 'completeness' => $score, 'words' => []]);
        }

        $this->getJson(self::URL)->assertJsonPath('data.data.0.attempts_count', 2)->assertJsonPath('data.data.0.average_score', 71);
    }

    public function test_bad_sentences_are_refused(): void
    {
        $this->postJson(self::URL, $this->sentence(['text' => 'I have 2 cats.']))->assertJsonValidationErrors('text');
        $this->postJson(self::URL, $this->sentence(['text' => 'ខ្ញុំ']))->assertJsonValidationErrors('text');
        $this->postJson(self::URL, $this->sentence(['text' => str_repeat('word ', 26).'end.']))->assertJsonValidationErrors('text');
        $this->postJson(self::URL, $this->sentence(['level_id' => 999]))->assertJsonValidationErrors('level_id');

        $this->postJson(self::URL, $this->sentence())->assertCreated();
        $this->postJson(self::URL, $this->sentence())->assertJsonValidationErrors('text'); // twice in a level
        $this->postJson(self::URL, $this->sentence(['level_id' => $this->a2->id]))->assertCreated(); // another level is fine
    }

    public function test_students_cannot_manage_sentences(): void
    {
        Passport::actingAs($this->userWithRole('student'));

        $this->getJson(self::URL)->assertForbidden();
        $this->postJson(self::URL, $this->sentence())->assertForbidden();
    }
}
