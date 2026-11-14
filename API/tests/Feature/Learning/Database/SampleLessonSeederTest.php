<?php

namespace Tests\Feature\Learning\Database;

use App\Enums\LessonSkill;
use App\Enums\PublishStatus;
use App\Enums\QuestionType;
use App\Models\Learning\Lesson;
use App\Support\WordCount;
use Database\Seeders\Learning\LevelSeeder;
use Database\Seeders\Learning\SampleLessonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class SampleLessonSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([LevelSeeder::class, SampleLessonSeeder::class]);
    }

    public function test_every_grammar_lesson_follows_the_grammar_template(): void
    {
        $lessons = Lesson::with(['course.level', 'examples', 'quiz.questions.options'])
            ->where('skill', LessonSkill::Grammar)->ordered()->get();

        $this->assertSame(['to-be-am-is-are', 'present-simple', 'a-an-the'], $lessons->where('course.level.code', 'A1')->take(3)->pluck('slug')->all());
        $this->assertSame(['A1', 'A2', 'B1'], $lessons->pluck('course.level.code')->unique()->sort()->values()->all());

        foreach ($lessons as $lesson) {
            foreach (['<h2>Explanation</h2>', '<h2>Form</h2>', '<table>', '<h2>When to use</h2>', '<h2>Common mistakes</h2>'] as $part) {
                $this->assertStringContainsString($part, $lesson->content, "{$lesson->slug} is missing {$part}");
            }

            $this->assertNotEmpty($lesson->title_km);
            $this->assertNotEmpty($lesson->content_km);
            $this->assertFalse($lesson->isPublished(), 'Sample lessons stay drafts until a teacher checks them.');

            $this->assertTrue($lesson->examples->count() >= 8 && $lesson->examples->count() <= 10, "{$lesson->slug} needs 8–10 examples");
            $this->assertTrue($lesson->examples->every(fn ($example) => filled($example->translation_km)));

            $questions = $lesson->quiz->questions;
            $this->assertTrue($questions->count() >= 10 && $questions->count() <= 15, "{$lesson->slug} needs 10–15 questions");
            $this->assertCount(5, $questions->pluck('type')->unique(), "{$lesson->slug} needs all 5 question types");

            foreach ($questions as $question) {
                $this->assertNotEmpty($question->explanation);
                $this->assertNotEmpty($question->explanation_km);
                $correct = $question->options->where('is_correct', true)->count();
                $question->type->isChoice()
                    ? $this->assertSame(1, $correct, "{$lesson->slug}: \"{$question->prompt}\" needs one correct answer")
                    : $this->assertSame($question->options->count(), $correct);
            }
        }
    }

    public function test_one_a1_course_holds_lessons_of_several_skills(): void
    {
        $lessons = Lesson::with(['course.level', 'examples', 'quiz.questions.options'])
            ->whereRelation('course', 'slug', 'english-for-beginners')->ordered()->get();

        $this->assertSame(['english-for-beginners'], $lessons->pluck('course.slug')->unique()->values()->all());
        $this->assertSame(['grammar', 'vocabulary', 'reading', 'listening', 'writing'], $lessons->pluck('skill.value')->unique()->values()->all());

        foreach ($lessons as $lesson) {
            $this->assertSame('A1', $lesson->course->level->code);
            $this->assertFalse($lesson->isPublished(), 'Sample lessons stay drafts until a teacher checks them.');
            $this->assertNotEmpty($lesson->title_km);
            $this->assertNotEmpty($lesson->content_km);
            $this->assertNotEmpty($lesson->examples);

            if ($lesson->skill === LessonSkill::Writing) {
                continue; // a teacher checks writing — no quiz
            }
            $this->assertNotEmpty($lesson->quiz->questions);

            foreach ($lesson->quiz->questions as $question) {
                $correct = $question->options->where('is_correct', true)->count();
                $question->type->isChoice()
                    ? $this->assertSame(1, $correct, "{$lesson->slug}: \"{$question->prompt}\" needs one correct answer")
                    : $this->assertSame($question->options->count(), $correct);
            }
        }
    }

    public function test_reading_lesson_has_a_text_words_to_know_and_a_quiz(): void
    {
        $lesson = Lesson::with(['words', 'quiz.questions'])->where('skill', LessonSkill::Reading)->sole();

        foreach (['<h2>Before you read</h2>', '<h2>Read the text</h2>'] as $part) {
            $this->assertStringContainsString($part, $lesson->content, "{$lesson->slug} is missing {$part}");
        }
        $this->assertGreaterThanOrEqual(5, $lesson->words->count());
        foreach ($lesson->words as $word) {
            $this->assertNotEmpty($word->meaning_en, "{$word->word} needs an English meaning");
            $this->assertNotEmpty($word->meaning_km, "{$word->word} needs a Khmer meaning");
        }
        $this->assertGreaterThanOrEqual(5, $lesson->quiz->questions->count());
    }

    public function test_listening_lesson_has_audio_a_transcript_and_a_quiz(): void
    {
        $lesson = Lesson::with('quiz.questions')->where('skill', LessonSkill::Listening)->sole();

        $this->assertSame('learning/audio/samples/at-the-market.m4a', $lesson->getRawOriginal('audio_url'));
        Storage::disk('public')->assertExists('learning/audio/samples/at-the-market.m4a');
        $this->assertStringContainsString('<strong>Dara:</strong>', $lesson->transcript);
        $this->assertStringContainsString('<h2>Before you listen</h2>', $lesson->content);
        $this->assertGreaterThanOrEqual(5, $lesson->quiz->questions->count());
    }

    public function test_writing_lessons_have_a_topic_a_checklist_a_word_target_and_a_sample_answer(): void
    {
        $lessons = Lesson::with(['course.level', 'quiz'])->where('skill', LessonSkill::Writing)->get();

        $this->assertSame(['A1', 'A2', 'B1'], $lessons->pluck('course.level.code')->sort()->values()->all());

        foreach ($lessons as $lesson) {
            $this->assertNotEmpty($lesson->writing_prompt, "{$lesson->slug} needs a topic");
            $this->assertFalse($lesson->isPublished(), 'Sample lessons stay drafts until a teacher checks them.');
            $this->assertNotEmpty($lesson->content_km);
            $this->assertGreaterThanOrEqual(3, count($lesson->checklist));
            $this->assertNull($lesson->quiz);

            $words = WordCount::of(strip_tags($lesson->sample_answer));
            $this->assertTrue(
                $words >= $lesson->min_words && $words <= $lesson->max_words,
                "{$lesson->slug}: the sample answer has {$words} words, it should fit {$lesson->min_words}–{$lesson->max_words}.",
            );
        }
    }

    public function test_how_to_write_lessons_teach_then_show_a_marked_example(): void
    {
        foreach (['how-to-write-a-paragraph', 'how-to-write-a-short-essay'] as $slug) {
            $content = Lesson::where('slug', $slug)->sole()->content;

            $this->assertStringContainsString('<h2>The ', $content, "{$slug} explains the parts");
            $this->assertStringContainsString('<h2>Example</h2>', $content, "{$slug} shows an example");
            $this->assertStringContainsString('<mark>', $content, "{$slug} highlights the key sentences");
            $this->assertStringContainsString('<h2>How to write it</h2>', $content);
        }
    }

    public function test_vocabulary_lesson_has_flashcard_words_with_khmer_and_examples(): void
    {
        $lesson = Lesson::with('words')->where('skill', LessonSkill::Vocabulary)->sole();

        $this->assertGreaterThanOrEqual(8, $lesson->words->count());
        foreach ($lesson->words as $word) {
            $this->assertNotEmpty($word->meaning_km, "{$word->word} needs a Khmer meaning");
            $this->assertNotEmpty($word->meaning_en, "{$word->word} needs an English meaning");
            $this->assertNotEmpty($word->example, "{$word->word} needs an example");
        }
    }

    public function test_seeder_can_run_again_without_duplicates(): void
    {
        $examples = Lesson::withCount('examples')->get()->sum('examples_count');
        $words = Lesson::withCount('words')->get()->sum('words_count');

        $this->seed(SampleLessonSeeder::class);

        $this->assertSame(self::lessonFileCount(), Lesson::count());
        $this->assertSame($examples, Lesson::withCount('examples')->get()->sum('examples_count'));
        $this->assertSame($words, Lesson::withCount('words')->get()->sum('words_count'));
        $this->assertSame(26, $words);
    }

    public function test_seeder_leaves_a_published_lesson_alone(): void
    {
        $lesson = Lesson::where('slug', 'present-simple')->sole();
        $lesson->update(['status' => PublishStatus::Published, 'title_en' => 'Present Simple (checked)']);
        $lesson->examples()->first()->delete();
        $examples = $lesson->examples()->count();

        $this->seed(SampleLessonSeeder::class);

        $lesson->refresh();
        $this->assertTrue($lesson->isPublished());
        $this->assertSame('Present Simple (checked)', $lesson->title_en);
        $this->assertSame($examples, $lesson->examples()->count());
    }

    public function test_seeded_lessons_appear_in_admin(): void
    {
        $this->seedRoles();
        Passport::actingAs($this->userWithRole('teacher'));

        $this->getJson('/api/web/admin/lessons?filter[status]=draft')
            ->assertOk()
            ->assertJsonPath('data.meta.total', self::lessonFileCount());
    }

    public function test_word_order_questions_have_words_to_mix(): void
    {
        $question = Lesson::with('quiz.questions.options')->first()->quiz->questions->firstWhere('type', QuestionType::WordOrder);

        $this->assertGreaterThan(2, str_word_count($question->options->first()->text));
    }

    private static function lessonFileCount(): int
    {
        return count(glob(database_path('seeders/Learning/sample-lessons/*.php')));
    }
}
