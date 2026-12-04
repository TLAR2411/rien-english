<?php

namespace Tests\Feature\Learning\Site;

use App\Models\Learning\Lesson;
use App\Models\Learning\MistakeReport;
use App\Models\Learning\Question;
use App\Models\Learning\Quiz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T40 — "Report a mistake" on a lesson or a question; the report reaches the admin Reports inbox. */
class ReportMistakeTest extends TestCase
{
    use RefreshDatabase;

    private Lesson $lesson;

    private Question $question;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->lesson = Lesson::factory()->create(['title_en' => 'To be: am, is, are']);
        $this->question = Question::factory()->for(Quiz::factory()->for($this->lesson))->create(['prompt' => 'I ___ a student.']);
    }

    public function test_a_visitor_reports_a_mistake_in_a_lesson(): void
    {
        $this->postJson('/api/web/site/reports', [
            'lesson_id' => $this->lesson->id, 'reason' => 'spelling', 'message' => 'The word "studnet" in line 2.',
        ])->assertCreated()->assertJsonPath('message', 'Thank you! We will check it.');

        $this->assertDatabaseHas('mistake_reports', [
            'lesson_id' => $this->lesson->id, 'question_id' => null, 'user_id' => null,
            'reason' => 'spelling', 'status' => 'open',
        ]);
    }

    public function test_a_student_reports_a_question_and_its_lesson_is_saved_too(): void
    {
        $student = $this->userWithRole('student');
        Passport::actingAs($student);

        $this->postJson('/api/web/site/reports', ['question_id' => $this->question->id, 'reason' => 'wrong_answer'])
            ->assertCreated();

        $this->assertDatabaseHas('mistake_reports', [
            'lesson_id' => $this->lesson->id, 'question_id' => $this->question->id, 'user_id' => $student->id,
        ]);
    }

    public function test_report_is_checked(): void
    {
        config(['learning.reports.per_minute' => 50]);
        $draft = Lesson::factory()->draft()->create();
        $draftQuestion = Question::factory()->for(Quiz::factory()->for($draft))->create();

        $this->postJson('/api/web/site/reports', ['reason' => 'spelling'])->assertJsonValidationErrors('lesson_id');
        $this->postJson('/api/web/site/reports', ['lesson_id' => $this->lesson->id, 'reason' => 'bad'])->assertJsonValidationErrors('reason');
        // "Something else" needs a message
        $this->postJson('/api/web/site/reports', ['lesson_id' => $this->lesson->id, 'reason' => 'other'])->assertJsonValidationErrors('message');
        $this->postJson('/api/web/site/reports', [
            'lesson_id' => $this->lesson->id, 'reason' => 'other', 'message' => str_repeat('a', 1001),
        ])->assertJsonValidationErrors('message');
        // Draft lessons and their questions cannot be reported
        $this->postJson('/api/web/site/reports', ['lesson_id' => $draft->id, 'reason' => 'spelling'])->assertJsonValidationErrors('lesson_id');
        $this->postJson('/api/web/site/reports', ['question_id' => $draftQuestion->id, 'reason' => 'spelling'])->assertJsonValidationErrors('question_id');
        $this->postJson('/api/web/site/reports', ['question_id' => 999999, 'reason' => 'spelling'])->assertJsonValidationErrors('question_id');

        $this->assertDatabaseCount('mistake_reports', 0);
    }

    public function test_too_many_reports_are_stopped(): void
    {
        config(['learning.reports.per_minute' => 5]);

        foreach (range(1, 5) as $i) {
            $this->postJson('/api/web/site/reports', ['lesson_id' => $this->lesson->id, 'reason' => 'spelling'])->assertCreated();
        }
        $this->postJson('/api/web/site/reports', ['lesson_id' => $this->lesson->id, 'reason' => 'spelling'])->assertStatus(429);
    }

    public function test_students_cannot_open_the_reports_inbox(): void
    {
        $report = $this->report();
        Passport::actingAs($this->userWithRole('student'));

        $this->getJson('/api/web/admin/reports')->assertForbidden();
        $this->patchJson("/api/web/admin/reports/{$report->id}/status", ['status' => 'fixed'])->assertForbidden();
    }

    public function test_teacher_sees_open_reports_oldest_first(): void
    {
        $first = $this->report(['question_id' => $this->question->id, 'reason' => 'wrong_answer']);
        $second = $this->report(['message' => 'Audio does not play.', 'reason' => 'media']);
        $this->report(['status' => 'fixed']);
        Passport::actingAs($this->userWithRole('teacher'));

        $this->getJson('/api/web/admin/reports?filter[status]=open')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.data.0.id', $first->id)
            ->assertJsonPath('data.data.0.question.prompt', 'I ___ a student.')
            ->assertJsonPath('data.data.0.lesson.title_en', 'To be: am, is, are')
            ->assertJsonPath('data.data.0.reporter', null)
            ->assertJsonPath('data.data.1.id', $second->id)
            ->assertJsonPath('data.data.1.question', null);

        // All: open ones first
        $this->getJson('/api/web/admin/reports')->assertJsonPath('data.meta.total', 3)->assertJsonPath('data.data.0.status', 'open');
        $this->getJson('/api/web/admin/reports?filter[search]=Audio')->assertJsonPath('data.meta.total', 1);
        $this->getJson('/api/web/admin/reports?filter[search]=a+student')->assertJsonPath('data.meta.total', 1);
    }

    public function test_teacher_marks_a_report_fixed_and_opens_it_again(): void
    {
        $report = $this->report();
        $teacher = $this->userWithRole('teacher');
        Passport::actingAs($teacher);

        $this->patchJson("/api/web/admin/reports/{$report->id}/status", ['status' => 'fixed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'fixed')
            ->assertJsonPath('data.handler.id', $teacher->id);
        $this->assertNotNull($report->fresh()->handled_at);

        $this->patchJson("/api/web/admin/reports/{$report->id}/status", ['status' => 'open'])->assertJsonPath('data.handler', null);
        $this->assertNull($report->fresh()->handled_by);

        $this->patchJson("/api/web/admin/reports/{$report->id}/status", ['status' => 'done'])->assertJsonValidationErrors('status');
    }

    private function report(array $attributes = []): MistakeReport
    {
        return MistakeReport::create(['lesson_id' => $this->lesson->id, 'reason' => 'spelling', ...$attributes]);
    }
}
