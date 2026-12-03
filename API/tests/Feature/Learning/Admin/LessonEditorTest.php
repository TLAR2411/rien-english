<?php

namespace Tests\Feature\Learning\Admin;

use App\Models\Learning\Course;
use App\Models\Learning\Lesson;
use App\Models\Learning\LessonExample;
use App\Models\Learning\LessonWord;
use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class LessonEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Passport::actingAs($this->userWithRole('teacher'));
    }

    private function payload(array $overrides = []): array
    {
        return [
            'course_id' => Course::factory()->create()->id,
            'skill' => 'grammar',
            'title_en' => 'Present Simple',
            'title_km' => 'បច្ចុប្បន្នកាលសាមញ្ញ',
            'summary' => 'Talk about habits.',
            'content' => '<h2>Explanation</h2><p><strong>I work</strong> every day.</p>',
            'content_km' => '<p>យើងប្រើ…</p>',
            'status' => 'draft',
            ...$overrides,
        ];
    }

    public function test_teacher_can_create_a_lesson_with_formatted_text(): void
    {
        $this->postJson('/api/web/admin/lessons', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.slug', 'present-simple');

        $lesson = Lesson::first();
        $this->assertSame('<h2>Explanation</h2><p><strong>I work</strong> every day.</p>', $lesson->content);
        $this->assertSame('បច្ចុប្បន្នកាលសាមញ្ញ', $lesson->title_km);
    }

    public function test_dangerous_html_is_removed(): void
    {
        $this->postJson('/api/web/admin/lessons', $this->payload([
            'content' => '<p onclick="steal()">Hi</p><script>alert(1)</script><table><tbody><tr><td>I am</td></tr></tbody></table>',
        ]))->assertCreated();

        $content = Lesson::first()->content;
        $this->assertStringNotContainsString('script', $content);
        $this->assertStringNotContainsString('onclick', $content);
        $this->assertStringContainsString('<td>I am</td>', $content);
    }

    public function test_teacher_can_open_and_edit_a_lesson(): void
    {
        $lesson = Lesson::factory()->create();

        $this->getJson("/api/web/admin/lessons/{$lesson->id}")
            ->assertOk()
            ->assertJsonPath('data.content', $lesson->content);

        $this->putJson("/api/web/admin/lessons/{$lesson->id}", $this->payload(['course_id' => $lesson->course_id, 'title_en' => 'Changed', 'status' => 'published']))
            ->assertOk();

        $this->assertSame('Changed', $lesson->fresh()->title_en);
        $this->assertTrue($lesson->fresh()->isPublished());
    }

    /** T57 — the lesson builder ticks its steps off with these counts. */
    public function test_opening_a_lesson_gives_the_counts_for_the_builder_steps(): void
    {
        $lesson = Lesson::factory()->create();
        LessonExample::factory()->count(3)->for($lesson)->create();
        LessonWord::factory()->count(2)->for($lesson)->create();

        $this->getJson("/api/web/admin/lessons/{$lesson->id}")
            ->assertOk()
            ->assertJsonPath('data.examples_count', 3)
            ->assertJsonPath('data.words_count', 2)
            ->assertJsonPath('data.questions_count', 0); // no quiz yet

        $quiz = Quiz::factory()->for($lesson)->create();
        Question::factory()->count(4)->for($quiz)->create();

        $this->getJson("/api/web/admin/lessons/{$lesson->id}")->assertJsonPath('data.questions_count', 4);
    }

    public function test_lesson_needs_a_course_a_known_skill_and_a_title(): void
    {
        $this->postJson('/api/web/admin/lessons', ['skill' => 'dancing', 'status' => 'draft'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['course_id', 'skill', 'title_en']);
    }

    /** QA: values the database cannot keep are refused with 422, not a server error */
    public function test_too_long_audio_link_and_negative_word_count_are_refused(): void
    {
        $this->postJson('/api/web/admin/lessons', $this->payload(['audio_url' => 'https://cdn.example.com/'.str_repeat('a', 260).'.mp3']))
            ->assertUnprocessable()->assertJsonValidationErrors('audio_url');
        $this->postJson('/api/web/admin/lessons', $this->payload(['max_words' => -5]))
            ->assertUnprocessable()->assertJsonValidationErrors('max_words');
    }

    /** QA: a long title that is already used still gets a slug that fits (…-2) */
    public function test_a_long_title_used_twice_gets_a_short_enough_slug(): void
    {
        $title = str_repeat('a', 255);
        $this->postJson('/api/web/admin/lessons', $this->payload(['title_en' => $title]))->assertCreated();
        $slug = $this->postJson('/api/web/admin/lessons', $this->payload(['title_en' => $title]))->assertCreated()->json('data.slug');

        $this->assertSame(255, strlen($slug));
        $this->assertStringEndsWith('-2', $slug);
    }
}
