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
        $this->assertSame(['A1', 'A2', 'B1', 'B2'], $lessons->pluck('course.level.code')->unique()->sort()->values()->all());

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

    public function test_reading_lessons_have_a_text_words_to_know_and_a_quiz(): void
    {
        $lessons = Lesson::with(['words', 'quiz.questions'])->where('skill', LessonSkill::Reading)->get();
        $this->assertNotEmpty($lessons);

        foreach ($lessons as $lesson) {
            foreach (['<h2>Before you read</h2>', '<h2>Read the text</h2>'] as $part) {
                $this->assertStringContainsString($part, $lesson->content, "{$lesson->slug} is missing {$part}");
            }
            $this->assertGreaterThanOrEqual(5, $lesson->words->count(), "{$lesson->slug} needs 5+ words to know");
            foreach ($lesson->words as $word) {
                $this->assertNotEmpty($word->meaning_en, "{$word->word} needs an English meaning");
                $this->assertNotEmpty($word->meaning_km, "{$word->word} needs a Khmer meaning");
            }
            $this->assertGreaterThanOrEqual(5, $lesson->quiz->questions->count(), "{$lesson->slug} needs 5+ questions");
        }
    }

    public function test_listening_lessons_have_audio_a_transcript_and_a_quiz(): void
    {
        $lessons = Lesson::with('quiz.questions')->where('skill', LessonSkill::Listening)->get();
        $this->assertSame(['listening-at-the-market', 'ielts-listening-form-completion'], $lessons->pluck('slug')->all());

        foreach ($lessons as $lesson) {
            $audio = $lesson->getRawOriginal('audio_url');
            $this->assertStringStartsWith('learning/audio/samples/', (string) $audio, "{$lesson->slug} needs audio");
            Storage::disk('public')->assertExists($audio);
            $this->assertStringContainsString('<p><strong>', $lesson->transcript, "{$lesson->slug} needs a transcript with speakers");
            $this->assertStringContainsString('<h2>Before you listen</h2>', $lesson->content);
            $this->assertGreaterThanOrEqual(5, $lesson->quiz->questions->count());
        }

        $this->assertStringContainsString('<strong>Dara:</strong>', $lessons->first()->transcript);
    }

    public function test_writing_lessons_have_a_topic_a_checklist_a_word_target_and_a_sample_answer(): void
    {
        $lessons = Lesson::with(['course.level', 'quiz'])->where('skill', LessonSkill::Writing)->get();

        $this->assertSame(['A1', 'A2', 'B1', 'B2', 'B2'], $lessons->pluck('course.level.code')->sort()->values()->all());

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
        $slugs = ['how-to-write-a-paragraph', 'how-to-write-a-short-essay', 'ielts-writing-task-1-describe-a-table', 'ielts-writing-task-2-opinion-essay'];

        foreach ($slugs as $slug) {
            $content = Lesson::where('slug', $slug)->sole()->content;

            $this->assertStringContainsString('<h2>The ', $content, "{$slug} explains the parts");
            $this->assertStringContainsString('<h2>Example</h2>', $content, "{$slug} shows an example");
            $this->assertStringContainsString('<mark>', $content, "{$slug} highlights the key sentences");
            $this->assertStringContainsString('<h2>How to write it</h2>', $content);
        }
    }

    public function test_vocabulary_lessons_have_flashcard_words_with_khmer_and_examples(): void
    {
        $lessons = Lesson::with('words')->where('skill', LessonSkill::Vocabulary)->get();
        $this->assertNotEmpty($lessons);

        foreach ($lessons as $lesson) {
            $this->assertGreaterThanOrEqual(8, $lesson->words->count(), "{$lesson->slug} needs 8+ words");
            foreach ($lesson->words as $word) {
                $this->assertNotEmpty($word->meaning_km, "{$word->word} needs a Khmer meaning");
                $this->assertNotEmpty($word->meaning_en, "{$word->word} needs an English meaning");
                $this->assertNotEmpty($word->example, "{$word->word} needs an example");
            }
        }
    }

    public function test_ielts_course_is_b2_and_teaches_every_test_skill(): void
    {
        $lessons = Lesson::with(['course.level', 'quiz.questions'])
            ->whereRelation('course', 'slug', 'ielts-preparation')->ordered()->get();

        $this->assertSame(['B2'], $lessons->pluck('course.level.code')->unique()->values()->all());
        $this->assertSame(range(1, $lessons->count()), $lessons->pluck('sort_order')->all());
        $this->assertSame(['reading', 'listening', 'grammar', 'vocabulary', 'writing'], $lessons->pluck('skill.value')->unique()->values()->all());

        foreach ($lessons as $lesson) {
            $this->assertStringStartsWith('ielts-', $lesson->slug);
            $this->assertFalse($lesson->isPublished(), 'Sample lessons stay drafts until a teacher checks them.');
            $this->assertNotEmpty($lesson->title_km);
            $this->assertNotEmpty($lesson->content_km);

            foreach ($lesson->quiz?->questions ?? [] as $question) {
                $this->assertNotEmpty($question->explanation, "{$lesson->slug}: \"{$question->prompt}\" needs an explanation");
                $this->assertNotEmpty($question->explanation_km, "{$lesson->slug}: \"{$question->prompt}\" needs a Khmer explanation");
            }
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
        $this->assertSame(self::wordCountInFiles(), $words);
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

    /** How many "words to know" the lesson files list. */
    private static function wordCountInFiles(): int
    {
        return array_sum(array_map(
            fn ($file) => count((require $file)['words'] ?? []),
            glob(database_path('seeders/Learning/sample-lessons/*.php')),
        ));
    }
}
