<?php

namespace Tests\Feature\Learning\Admin;

use App\Models\Learning\GameTopic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T84 — Admin → Game topics: Typing Fight topics with their words (admin + teacher). T86 — and paragraphs. T87 — and questions. */
class GameTopicAdminTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/admin/game-topics';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Passport::actingAs($this->userWithRole('teacher'));
    }

    /** $count words: aa, ab, ac … with a Khmer meaning. */
    private function words(int $count = 6): array
    {
        return collect(range(0, $count - 1))->map(fn ($i) => [
            'word' => 'a'.chr(97 + $i).'word',
            'meaning_km' => "ពាក្យ {$i}",
        ])->all();
    }

    private function topic(array $overrides = []): array
    {
        return ['name_en' => 'Sports', 'name_km' => 'កីឡា', 'icon' => 'tabler-ball-football', 'is_active' => true, 'words' => $this->words(), ...$overrides];
    }

    public function test_the_starter_topics_are_there(): void
    {
        $topics = GameTopic::with('words')->ordered()->get();

        $this->assertSame(
            ['Animals', 'Fruits', 'Food and drinks', 'Colors', 'Family', 'School', 'Body', 'Jobs', 'Places', 'Weather'],
            $topics->pluck('name_en')->all(),
        );
        foreach ($topics as $topic) {
            $this->assertTrue($topic->is_active);
            $this->assertNotEmpty($topic->name_km);
            $this->assertGreaterThanOrEqual(14, $topic->words->count(), $topic->name_en);
            foreach ($topic->words as $word) {
                $this->assertMatchesRegularExpression('/^[a-z]{2,12}$/', $word->word, "{$topic->name_en}: {$word->word}");
                $this->assertNotEmpty($word->meaning_km);
            }
        }
    }

    public function test_a_teacher_sees_the_topics_with_their_words(): void
    {
        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.data.0.name_en', 'Animals')
            ->assertJsonPath('data.data.0.words_count', 20)
            ->assertJsonPath('data.data.0.words.0.word', 'dog')
            ->assertJsonPath('data.meta.total', 10);
    }

    public function test_a_teacher_adds_a_topic_with_its_words(): void
    {
        $id = $this->postJson(self::URL, $this->topic(['words' => [['word' => '  Football ', 'meaning_km' => 'បាល់ទាត់'], ...$this->words()]]))
            ->assertCreated()
            ->assertJsonPath('data.name_en', 'Sports')
            ->assertJsonPath('data.words_count', 7)
            ->json('data.id');

        $topic = GameTopic::with('words')->findOrFail($id);
        $this->assertSame('football', $topic->words->first()->word, 'trimmed and lower-case');
        $this->assertSame('បាល់ទាត់', $topic->words->first()->meaning_km);
        $this->assertSame(11, $topic->sort_order, 'after the 10 starter topics');
    }

    public function test_editing_replaces_the_words_and_can_turn_a_topic_off(): void
    {
        $topic = GameTopic::where('name_en', 'Colors')->firstOrFail();

        $this->putJson(self::URL."/{$topic->id}", $this->topic(['name_en' => 'Colors', 'is_active' => false, 'words' => $this->words(5)]))
            ->assertOk();

        $topic->refresh();
        $this->assertFalse($topic->is_active);
        $this->assertSame(5, $topic->words()->count());
        $this->assertSame('aaword', $topic->words()->first()->word);
    }

    public function test_bad_words_are_refused(): void
    {
        $bad = [
            [['word' => 'rice field', 'meaning_km' => 'វាលស្រែ']],
            [['word' => "don't", 'meaning_km' => 'x']],
            [['word' => 'a', 'meaning_km' => 'x']],
            [['word' => 'supercalifragilistic', 'meaning_km' => 'x']],
            [['word' => 'apple', 'meaning_km' => '']],
            [['word' => 'aaword', 'meaning_km' => 'again']], // twice in the list
        ];
        foreach ($bad as $words) {
            $this->postJson(self::URL, $this->topic(['words' => [...$words, ...$this->words()]]))
                ->assertUnprocessable()
                ->assertJsonValidationErrorFor('words.0.'.($words[0]['meaning_km'] === '' ? 'meaning_km' : 'word'));
        }

        $this->postJson(self::URL, $this->topic(['words' => $this->words(4)]))->assertUnprocessable()->assertJsonValidationErrors('words');
        $this->postJson(self::URL, $this->topic(['name_en' => 'Animals']))->assertUnprocessable()->assertJsonValidationErrors('name_en');
        $this->postJson(self::URL, $this->topic(['icon' => '<script>']))->assertUnprocessable()->assertJsonValidationErrors('icon');
        $this->assertSame(10, GameTopic::count());
    }

    public function test_a_topic_can_be_moved_and_deleted_with_its_words(): void
    {
        $fruits = GameTopic::where('name_en', 'Fruits')->firstOrFail();

        $this->patchJson(self::URL."/{$fruits->id}/move", ['direction' => 'up'])->assertOk();
        $this->assertSame(1, $fruits->fresh()->sort_order);

        $this->deleteJson(self::URL."/{$fruits->id}")->assertOk();
        $this->assertModelMissing($fruits);
        $this->assertDatabaseMissing('game_topic_words', ['game_topic_id' => $fruits->id]);
    }

    public function test_a_teacher_saves_the_paragraphs_of_a_topic(): void
    {
        $text = 'I play football with my friends after school. It is fun and good for my body.';
        $id = $this->postJson(self::URL, $this->topic(['paragraphs' => ["  {$text}\n", '', "Basketball is a fast game.\nWe play it  in the park every Sunday."]]))
            ->assertCreated()
            ->assertJsonPath('data.paragraphs_count', 2)
            ->assertJsonPath('data.paragraphs.0', $text)
            ->assertJsonPath('data.paragraphs.1', 'Basketball is a fast game. We play it in the park every Sunday.')
            ->json('data.id');

        $this->putJson(self::URL."/{$id}", $this->topic(['paragraphs' => []]))->assertOk()->assertJsonPath('data.paragraphs_count', 0);
        $this->assertSame(0, GameTopic::findOrFail($id)->paragraphs()->count());

        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.data.0.paragraphs_count', 2);
    }

    public function test_bad_paragraphs_are_refused(): void
    {
        $long = str_repeat('We like to play games. ', 20);
        foreach (['I have 10 cats and 2 dogs at home with my family.', 'Too short.', $long, 'Hello <b>friend</b>, how are you today? I am fine.'] as $bad) {
            $this->postJson(self::URL, $this->topic(['paragraphs' => [$bad]]))
                ->assertUnprocessable()
                ->assertJsonValidationErrorFor('paragraphs.0');
        }

        $same = 'My school is near the river and it has a big garden.';
        $this->postJson(self::URL, $this->topic(['paragraphs' => [$same, $same]]))->assertUnprocessable()->assertJsonValidationErrorFor('paragraphs.1');
        $this->postJson(self::URL, $this->topic(['paragraphs' => array_map(fn ($i) => "Paragraph number {$this->numberWord($i)} is here for the test.", range(1, 21))]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('paragraphs');
    }

    public function test_a_teacher_saves_the_questions_of_a_topic(): void
    {
        $questions = [
            ['question' => '  Which sport   uses a racket? ', 'answers' => ['tennis', 'football', 'swimming']],
            ['question' => 'Where do you swim?', 'answers' => ['pool', 'library', 'bus stop']],
        ];
        $id = $this->postJson(self::URL, $this->topic(['questions' => $questions]))
            ->assertCreated()
            ->assertJsonPath('data.questions_count', 2)
            ->assertJsonPath('data.questions.0.question', 'Which sport uses a racket?')
            ->assertJsonPath('data.questions.0.answers', ['tennis', 'football', 'swimming'])
            ->json('data.id');

        $question = GameTopic::findOrFail($id)->questions()->first();
        $this->assertSame('tennis', $question->answer, 'the first answer is the right one');
        $this->assertSame(['football', 'swimming'], [$question->wrong_1, $question->wrong_2]);

        $this->putJson(self::URL."/{$id}", $this->topic(['questions' => []]))->assertOk()->assertJsonPath('data.questions_count', 0);
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.data.0.questions_count', 5);
    }

    public function test_bad_questions_are_refused(): void
    {
        $bad = [
            ['question' => 'Two answers?', 'answers' => ['yes', 'no']],
            ['question' => 'Numbers?', 'answers' => ['10', 'ten', 'one']],
            ['question' => '', 'answers' => ['red', 'blue', 'green']],
            ['question' => 'Too long answer?', 'answers' => [str_repeat('a', 31), 'b', 'c']],
        ];
        foreach ($bad as $question) {
            $this->postJson(self::URL, $this->topic(['questions' => [$question]]))->assertUnprocessable();
        }

        // "go" is the start of "goes": a student could never type "goes"
        $this->postJson(self::URL, $this->topic(['questions' => [['question' => 'He ... to school.', 'answers' => ['goes', 'go', 'going']]]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('questions.0.answers');
        $this->postJson(self::URL, $this->topic(['questions' => [['question' => 'Same?', 'answers' => ['Red', 'red', 'blue']]]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('questions.0.answers');
    }

    private function numberWord(int $i): string
    {
        return str_repeat('a', $i).'b';
    }

    public function test_students_cannot_manage_topics(): void
    {
        Passport::actingAs($this->userWithRole('student'));

        $this->getJson(self::URL)->assertForbidden();
        $this->postJson(self::URL, $this->topic())->assertForbidden();
    }
}
