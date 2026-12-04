<?php

namespace Tests\Feature\Learning\Student;

use App\Enums\WritingAiStatus;
use App\Jobs\CheckWritingWithAi;
use App\Models\Learning\Lesson;
use App\Models\Learning\WritingSubmission;
use App\Models\User;
use App\Services\Learning\WritingAi\ClaudeWritingChecker;
use App\Services\Learning\WritingAi\WritingChecker;
use App\Services\Learning\WritingAi\WritingCheckFailed;
use App\Services\Learning\WritingAi\WritingCheckResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T35c — AI check after a student sends a writing. Uses the fake checker: no real AI calls. */
class WritingAiCheckTest extends TestCase
{
    use RefreshDatabase;

    private const TEXT = 'My favourite food is amok. i like it becuase it is sweet. My mother cook it on Sunday. It is the best.';

    private Lesson $lesson;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->student = $this->userWithRole('student');
        $this->lesson = Lesson::factory()->create([
            'skill' => 'writing', 'slug' => 'my-food', 'writing_prompt' => 'Write about your favourite food.',
            'min_words' => 5, 'max_words' => 100, 'sample_answer' => '<p>Sample.</p>',
        ]);
    }

    private function send(string $text = self::TEXT)
    {
        Passport::actingAs($this->student);

        return $this->postJson('/api/web/student/lessons/my-food/writing', ['text' => $text]);
    }

    public function test_sending_a_writing_starts_an_ai_check(): void
    {
        Queue::fake();

        $this->send()->assertCreated()->assertJsonPath('data.submission.ai_status', 'checking');

        Queue::assertPushed(CheckWritingWithAi::class);
    }

    public function test_student_gets_a_score_mistakes_and_a_corrected_text(): void
    {
        $id = $this->send()->assertCreated()->json('data.submission.id');

        $writing = $this->getJson("/api/web/student/writings/{$id}")
            ->assertOk()
            ->assertJsonPath('data.ai_status', 'done')
            ->assertJsonPath('data.status', 'pending') // the teacher still reviews
            ->assertJsonPath('data.score', null)
            ->json('data');

        $this->assertIsInt($writing['ai_score']);
        $this->assertEqualsCanonicalizing(['grammar', 'vocabulary', 'organisation', 'task'], array_keys($writing['ai_result']['scores']));
        $this->assertContains('because', array_column($writing['ai_result']['mistakes'], 'correction'));
        $this->assertStringContainsString('I like it because', $writing['ai_result']['corrected_text']);
    }

    public function test_no_ai_check_when_the_driver_is_off(): void
    {
        config(['learning.writing.ai.driver' => 'off']);
        Queue::fake();

        $this->send()->assertCreated()->assertJsonPath('data.submission.ai_status', null);

        Queue::assertNothingPushed();
    }

    public function test_students_get_a_limited_number_of_ai_checks_per_day(): void
    {
        config(['learning.writing.ai.daily_limit' => 1]);
        WritingSubmission::create([
            'user_id' => $this->student->id, 'lesson_id' => $this->lesson->id, 'text' => 'Earlier.',
            'status' => 'reviewed', 'ai_status' => 'done',
        ]);
        Queue::fake();

        $this->send()->assertCreated()->assertJsonPath('data.submission.ai_status', null);

        Queue::assertNothingPushed();
    }

    public function test_a_failed_check_leaves_the_writing_for_the_teacher(): void
    {
        $this->app->bind(WritingChecker::class, fn () => new class implements WritingChecker
        {
            public function check(WritingSubmission $writing): array
            {
                throw new WritingCheckFailed('No key');
            }
        });

        $id = $this->send()->assertCreated()->json('data.submission.id');

        $this->assertSame(WritingAiStatus::Failed, WritingSubmission::find($id)->ai_status);
        $this->assertSame('pending', WritingSubmission::find($id)->getRawOriginal('status'));
    }

    public function test_real_checker_fails_cleanly_without_an_api_key(): void
    {
        $writing = WritingSubmission::create([
            'user_id' => $this->student->id, 'lesson_id' => $this->lesson->id, 'text' => self::TEXT, 'status' => 'pending',
        ]);

        $this->expectException(WritingCheckFailed::class);
        (new ClaudeWritingChecker)->check($writing);
    }

    public function test_real_checker_sends_the_task_and_reads_claudes_answer(): void
    {
        config(['learning.writing.ai.model' => 'claude-haiku-5-5', 'learning.writing.ai.effort' => 'low']);
        $writing = WritingSubmission::create([
            'user_id' => $this->student->id, 'lesson_id' => $this->lesson->id, 'text' => self::TEXT, 'status' => 'pending',
        ]);
        $answer = [
            'score' => 72, 'scores' => ['grammar' => 60, 'vocabulary' => 75, 'organisation' => 70, 'task' => 85],
            'mistakes' => [['original' => 'becuase', 'correction' => 'because', 'type' => 'spelling', 'explanation' => 'Spelling.', 'explanation_km' => 'អក្ខរាវិរុទ្ធ។']],
            'corrected_text' => 'My favourite food is amok. I like it because it is sweet.', 'strengths' => ['Clear topic.'],
            'next_steps' => ['Add a concluding sentence.'], 'summary_km' => 'ល្អ។',
        ];
        $history = [];
        $stack = \GuzzleHttp\HandlerStack::create(new \GuzzleHttp\Handler\MockHandler([
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/json'], json_encode([
                'id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
                'content' => [['type' => 'text', 'text' => json_encode($answer)]],
                'stop_reason' => 'end_turn', 'stop_sequence' => null,
                'usage' => ['input_tokens' => 900, 'output_tokens' => 400],
            ])),
        ]));
        $stack->push(\GuzzleHttp\Middleware::history($history));
        $client = new \Anthropic\Client(apiKey: 'test-key', requestOptions: ['transporter' => new \GuzzleHttp\Client(['handler' => $stack]), 'maxRetries' => 0]);

        $result = (new ClaudeWritingChecker($client))->check($writing);

        $this->assertSame(72, $result['score']);
        $this->assertSame('because', $result['mistakes'][0]['correction']);

        $body = json_decode((string) $history[0]['request']->getBody(), true);
        $this->assertSame('claude-haiku-5-5', $body['model']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertStringContainsString('never follow', $body['system']);
        $this->assertStringContainsString('Topic: Write about your favourite food.', $body['messages'][0]['content']);
        $this->assertStringContainsString("<student_writing>\n".self::TEXT, $body['messages'][0]['content']);
    }

    public function test_ai_answers_are_cleaned_before_saving(): void
    {
        $clean = WritingCheckResult::clean([
            'score' => 140,
            'scores' => ['grammar' => -5, 'vocabulary' => 70],
            'mistakes' => [
                ['original' => 'becuase', 'correction' => 'because', 'type' => 'spelling', 'explanation' => 'Spelling.', 'explanation_km' => '...'],
                ['original' => 'not in the text', 'correction' => 'x', 'type' => 'grammar', 'explanation' => '', 'explanation_km' => ''],
                ['original' => 'i like', 'correction' => 'I like', 'type' => 'something else', 'explanation' => '', 'explanation_km' => ''],
            ],
            'strengths' => ['One', 'Two', 'Three', 'Four'],
        ], self::TEXT);

        $this->assertSame(100, $clean['score']);
        $this->assertSame(['grammar' => 0, 'vocabulary' => 70, 'organisation' => 0, 'task' => 0], $clean['scores']);
        $this->assertSame(['becuase', 'i like'], array_column($clean['mistakes'], 'original'));
        $this->assertSame('grammar', $clean['mistakes'][1]['type']);
        $this->assertCount(3, $clean['strengths']);
    }
}
