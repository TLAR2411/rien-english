<?php

namespace Tests\Feature\Learning\Student;

use App\Models\Learning\Level;
use App\Models\Learning\SpeakingAttempt;
use App\Models\Learning\SpeakingSentence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** T97 — Speaking practice: hear a sentence, record it, get a score for each word (Azure or sample scores). */
class SpeakingTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/web/student/speaking';

    private User $student;

    private Level $a1;

    private Level $a2;

    private SpeakingSentence $sentence;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-04 09:00:00');
        $this->seedRoles();
        $this->student = $this->userWithRole('student');
        $this->a1 = Level::factory()->create(['code' => 'A1', 'sort_order' => 1]);
        $this->a2 = Level::factory()->create(['code' => 'A2', 'sort_order' => 2]);
        $this->sentence = SpeakingSentence::create(['level_id' => $this->a1->id, 'text' => 'Hello, my name is Dara.', 'meaning_km' => 'សួស្តី ខ្ញុំឈ្មោះដារ៉ា។']);
        SpeakingSentence::create(['level_id' => $this->a1->id, 'text' => 'I am a student.']);
        SpeakingSentence::create(['level_id' => $this->a2->id, 'text' => 'She usually walks to school.']);
        SpeakingSentence::create(['level_id' => $this->a2->id, 'text' => 'Not shown.', 'is_active' => false]);
        if ($this->name() !== 'test_guests_get_401') {
            Passport::actingAs($this->student);
        }
    }

    /** A WAV recording: 16 kHz, 16-bit, mono (what the browser sends), $seconds long. */
    private function wav(float $seconds = 2, int $rate = 16000, int $channels = 1): UploadedFile
    {
        $data = str_repeat("\x01\x00", (int) ($rate * $seconds * $channels));
        $header = 'RIFF'.pack('V', 36 + strlen($data)).'WAVE'
            .'fmt '.pack('VvvVVvv', 16, 1, $channels, $rate, $rate * 2 * $channels, 2 * $channels, 16)
            .'data'.pack('V', strlen($data));

        return UploadedFile::fake()->createWithContent('speech.wav', $header.$data);
    }

    private function send(?SpeakingSentence $sentence = null, ?UploadedFile $audio = null)
    {
        return $this->post(self::URL.'/'.($sentence ?? $this->sentence)->id, ['audio' => $audio ?? $this->wav()], ['Accept' => 'application/json']);
    }

    private function useAzure(): void
    {
        config(['learning.speaking.driver' => 'azure', 'services.azure_speech.key' => 'test-key', 'services.azure_speech.region' => 'southeastasia']);
    }

    /** An Azure answer for "Hello, my name is Dara.": "name" said badly, "Dara" missed, an extra "um". */
    private function azureAnswer(bool $nested = false): array
    {
        $word = fn (string $w, int $score, string $error = 'None', array $phonemes = []) => $nested
            ? ['Word' => $w, 'PronunciationAssessment' => ['AccuracyScore' => $score, 'ErrorType' => $error], 'Phonemes' => array_map(fn ($p) => ['Phoneme' => $p[0], 'PronunciationAssessment' => ['AccuracyScore' => $p[1]]], $phonemes)]
            : ['Word' => $w, 'AccuracyScore' => $score, 'ErrorType' => $error, 'Phonemes' => array_map(fn ($p) => ['Phoneme' => $p[0], 'AccuracyScore' => $p[1]], $phonemes)];
        $scores = ['AccuracyScore' => 71.5, 'FluencyScore' => 80, 'CompletenessScore' => 80, 'PronScore' => 74.2];

        return [
            'RecognitionStatus' => 'Success',
            'NBest' => [[
                'Lexical' => 'hello um my name is',
                ...($nested ? ['PronunciationAssessment' => $scores] : $scores),
                'Words' => [
                    $word('hello', 95, 'None', [['h', 96], ['ə', 92]]),
                    $word('um', 0, 'Insertion'),
                    $word('my', 72),
                    $word('name', 40, 'Mispronunciation', [['n', 90], ['eɪ', 35], ['m', 55]]),
                    $word('is', 88),
                    $word('dara', 0, 'Omission'),
                ],
            ]],
        ];
    }

    public function test_guests_get_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->post(self::URL.'/'.$this->sentence->id, ['audio' => $this->wav()], ['Accept' => 'application/json'])->assertUnauthorized();
    }

    public function test_the_page_shows_my_level_sentences_with_my_best_score(): void
    {
        $this->student->forceFill(['level_id' => $this->a2->id])->saveQuietly();
        SpeakingAttempt::create(['user_id' => $this->student->id, 'speaking_sentence_id' => $this->sentence->id, 'score' => 60, 'accuracy' => 60, 'fluency' => 60, 'completeness' => 60, 'words' => []]);
        SpeakingAttempt::create(['user_id' => $this->student->id, 'speaking_sentence_id' => $this->sentence->id, 'score' => 85, 'accuracy' => 85, 'fluency' => 85, 'completeness' => 85, 'words' => []]);

        // My level first (A2): the turned-off sentence is not shown
        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.ready', true)
            ->assertJsonPath('data.is_sample', true)
            ->assertJsonPath('data.level.code', 'A2')
            ->assertJsonCount(2, 'data.levels')
            ->assertJsonCount(1, 'data.sentences')
            ->assertJsonPath('data.sentences.0.text', 'She usually walks to school.');

        // Another level, with my best score and number of tries
        $this->getJson(self::URL.'?level=A1')
            ->assertOk()
            ->assertJsonPath('data.level.code', 'A1')
            ->assertJsonPath('data.sentences.0.text', 'Hello, my name is Dara.')
            ->assertJsonPath('data.sentences.0.meaning_km', 'សួស្តី ខ្ញុំឈ្មោះដារ៉ា។')
            ->assertJsonPath('data.sentences.0.best_score', 85)
            ->assertJsonPath('data.sentences.0.tries', 2)
            ->assertJsonPath('data.sentences.1.best_score', null);
    }

    public function test_a_recording_gets_sample_scores_and_is_saved(): void
    {
        $response = $this->send()
            ->assertCreated()
            ->assertJsonPath('data.is_sample', true)
            ->assertJsonPath('data.is_new_best', true)
            ->assertJsonCount(5, 'data.words')
            ->assertJsonPath('data.words.0.text', 'Hello,')
            ->assertJsonPath('data.words.4.text', 'Dara.');

        foreach ($response->json('data.words') as $word) {
            $this->assertContains($word['color'], ['green', 'yellow', 'red']);
            $this->assertGreaterThanOrEqual(0, $word['score']);
            $this->assertLessThanOrEqual(100, $word['score']);
        }

        $attempt = SpeakingAttempt::sole();
        $this->assertSame($this->student->id, $attempt->user_id);
        $this->assertSame($response->json('data.score'), $attempt->score);
        $this->assertTrue($attempt->is_sample);
        $this->assertSame(config('learning.speaking.daily_limit') - 1, $response->json('data.tries_left_today'));
    }

    public function test_speaking_practice_counts_for_the_streak_and_the_practice_tab(): void
    {
        $this->getJson('/api/web/student/practice')->assertJsonPath('data.speaking.sentences', 0)->assertJsonPath('data.speaking.average', null);

        $score = $this->send()->assertCreated()->json('data.score');

        $this->getJson('/api/web/student/practice')
            ->assertJsonPath('data.speaking.sentences', 1)
            ->assertJsonPath('data.speaking.average', $score);
        $this->getJson('/api/web/student/achievements')->assertOk()->assertJsonPath('data.streak.today_done', true);
    }

    public function test_bad_recordings_are_refused(): void
    {
        $this->post(self::URL.'/'.$this->sentence->id, [], ['Accept' => 'application/json'])->assertJsonValidationErrors('audio');
        $this->send(audio: UploadedFile::fake()->createWithContent('speech.wav', 'not a wav file at all, only text'))->assertJsonValidationErrors('audio');
        $this->send(audio: UploadedFile::fake()->create('speech.mp3', 20, 'audio/mpeg'))->assertJsonValidationErrors('audio');
        $this->send(audio: $this->wav(2, 44100))->assertJsonValidationErrors('audio'); // not 16 kHz
        $this->send(audio: $this->wav(2, 16000, 2))->assertJsonValidationErrors('audio'); // stereo
        $this->send(audio: $this->wav(0.2))->assertJsonValidationErrors('audio'); // too short
        $this->send(audio: $this->wav(20))->assertJsonValidationErrors('audio'); // too long

        $this->assertSame(0, SpeakingAttempt::count());
    }

    public function test_a_turned_off_sentence_cannot_be_practised(): void
    {
        $off = SpeakingSentence::where('is_active', false)->sole();

        $this->send($off)->assertNotFound();
    }

    public function test_the_daily_limit_stops_more_recordings(): void
    {
        config(['learning.speaking.daily_limit' => 1]);

        $this->send()->assertCreated()->assertJsonPath('data.tries_left_today', 0);
        $this->send()->assertStatus(429)->assertJsonPath('reason', 'daily_limit');

        // Tomorrow it works again
        $this->travel(1)->days();
        $this->send()->assertCreated();
    }

    public function test_without_an_azure_key_the_browser_checks_the_words(): void
    {
        config(['learning.speaking.driver' => 'azure', 'services.azure_speech.key' => null]);
        Http::fake();

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.ready', true)
            ->assertJsonPath('data.mode', 'browser')
            ->assertJsonPath('data.is_sample', false)
            ->assertJsonCount(2, 'data.sentences');
        // A recording is not used in browser mode: the page reloads and sends the words it heard
        $this->send()->assertStatus(409)->assertJsonPath('reason', 'mode_changed')->assertJsonPath('mode', 'browser');
        $this->heard(['hello my name is Dara'])->assertCreated()->assertJsonPath('data.score', 100);

        Http::assertNothingSent();
        $this->assertSame('browser', SpeakingAttempt::sole()->source);
    }

    public function test_switched_off_students_can_only_listen(): void
    {
        config(['learning.speaking.driver' => 'off']);

        $this->getJson(self::URL)->assertJsonPath('data.ready', false)->assertJsonPath('data.mode', null)->assertJsonPath('data.not_ready_reason', 'off');
        $this->heard(['hello my name is Dara'])->assertStatus(503)->assertJsonPath('reason', 'off');
        $this->send()->assertStatus(503)->assertJsonPath('reason', 'off');
        $this->assertSame(0, SpeakingAttempt::count());
    }

    private function heard(array $transcripts, ?SpeakingSentence $sentence = null)
    {
        return $this->postJson(self::URL.'/'.($sentence ?? $this->sentence)->id.'/heard', ['transcripts' => $transcripts]);
    }

    private function useBrowser(): void
    {
        config(['learning.speaking.driver' => 'browser']);
    }

    public function test_browser_mode_colors_each_word_by_what_was_heard(): void
    {
        $this->useBrowser();

        // "name" heard as "names" (close → yellow), "Dara" not heard (red), an extra "um"
        $this->heard(['hello um my names is'])
            ->assertCreated()
            ->assertJsonPath('data.source', 'browser')
            ->assertJsonPath('data.fluency', null)
            ->assertJsonPath('data.completeness', 80)
            ->assertJsonPath('data.extra_words', ['um'])
            ->assertJsonPath('data.heard', 'hello um my names is')
            ->assertJsonPath('data.words.0', ['text' => 'Hello,', 'score' => 100, 'error' => null, 'color' => 'green', 'sounds' => []])
            ->assertJsonPath('data.words.1.color', 'green')
            ->assertJsonPath('data.words.2.color', 'yellow')
            ->assertJsonPath('data.words.2.error', 'mispronounced')
            ->assertJsonPath('data.words.3.color', 'green')
            ->assertJsonPath('data.words.4', ['text' => 'Dara.', 'score' => 0, 'error' => 'missed', 'color' => 'red', 'sounds' => []])
            ->assertJsonPath('data.words.2.score', 71) // 4 of 5 letters alike
            ->assertJsonPath('data.score', 74); // (100 + 100 + 71 + 100 + 0) / 5

        $attempt = SpeakingAttempt::sole();
        $this->assertSame('browser', $attempt->source);
        $this->assertNull($attempt->fluency);
        $this->assertSame(74, $attempt->score);
    }

    public function test_browser_mode_gives_a_wrong_sentence_a_low_score(): void
    {
        $this->useBrowser();
        $sentence = SpeakingSentence::where('text', 'I am a student.')->sole();

        // The owner's test: "Hello world" for "I am a student." → every word red, score 0
        $this->heard(['Hello world', 'hello word'], $sentence)
            ->assertCreated()
            ->assertJsonPath('data.score', 0)
            ->assertJsonPath('data.completeness', 0)
            ->assertJsonPath('data.is_sample', false)
            ->assertJsonPath('data.words.*.color', ['red', 'red', 'red', 'red']);

        // Half right: only "I am" said → the missing words stay red
        $this->heard(['I am'], $sentence)->assertCreated()->assertJsonPath('data.score', 50);
    }

    public function test_test_mode_says_its_scores_are_samples(): void
    {
        config(['learning.speaking.driver' => 'fake']);

        $this->getJson(self::URL)->assertJsonPath('data.mode', 'fake')->assertJsonPath('data.is_sample', true);
        $this->send()->assertCreated()->assertJsonPath('data.is_sample', true)->assertJsonPath('data.source', 'fake');
    }

    public function test_browser_mode_keeps_the_best_guess_and_reads_numbers(): void
    {
        $this->useBrowser();
        $sentence = SpeakingSentence::create(['level_id' => $this->a1->id, 'text' => 'I have two cats.']);

        // The second guess fits better; "2" counts as "two"
        $this->heard(['I have to bats', 'I have 2 cats'], $sentence)
            ->assertCreated()
            ->assertJsonPath('data.score', 100)
            ->assertJsonPath('data.heard', 'I have 2 cats');
    }

    public function test_browser_mode_with_nothing_heard_asks_to_try_again(): void
    {
        $this->useBrowser();

        $this->heard(['', '  '])->assertStatus(422)->assertJsonPath('reason', 'not_heard');
        $this->heard([])->assertJsonValidationErrors('transcripts');
        $this->heard([str_repeat('a', 501)])->assertJsonValidationErrors('transcripts.0');
        $this->assertSame(0, SpeakingAttempt::count());
    }

    public function test_browser_mode_counts_for_the_daily_limit_and_the_streak(): void
    {
        $this->useBrowser();
        config(['learning.speaking.daily_limit' => 1]);

        $this->heard(['hello my name is Dara'])->assertCreated()->assertJsonPath('data.tries_left_today', 0);
        $this->heard(['hello my name is Dara'])->assertStatus(429);
        $this->getJson('/api/web/student/achievements')->assertJsonPath('data.streak.today_done', true);
    }

    public function test_the_heard_way_is_refused_when_azure_scores_the_recording(): void
    {
        $this->useAzure();
        Http::fake();

        $this->getJson(self::URL)->assertJsonPath('data.mode', 'azure');
        $this->heard(['hello my name is Dara'])->assertStatus(409)->assertJsonPath('mode', 'azure');
        $this->assertSame(0, SpeakingAttempt::count());
    }

    public function test_azure_scores_each_word_of_the_sentence(): void
    {
        $this->useAzure();
        Http::fake(['*.stt.speech.microsoft.com/*' => Http::response($this->azureAnswer())]);

        $this->send()
            ->assertCreated()
            ->assertJsonPath('data.is_sample', false)
            ->assertJsonPath('data.score', 74)
            ->assertJsonPath('data.accuracy', 72)
            ->assertJsonPath('data.fluency', 80)
            ->assertJsonPath('data.completeness', 80)
            ->assertJsonPath('data.extra_words', ['um'])
            ->assertJsonPath('data.words', [
                ['text' => 'Hello,', 'score' => 95, 'error' => null, 'color' => 'green', 'sounds' => []],
                ['text' => 'my', 'score' => 72, 'error' => null, 'color' => 'yellow', 'sounds' => []],
                ['text' => 'name', 'score' => 40, 'error' => 'mispronounced', 'color' => 'red', 'sounds' => [['sound' => 'eɪ', 'score' => 35], ['sound' => 'm', 'score' => 55]]],
                ['text' => 'is', 'score' => 88, 'error' => null, 'color' => 'green', 'sounds' => []],
                ['text' => 'Dara.', 'score' => 0, 'error' => 'missed', 'color' => 'red', 'sounds' => []],
            ]);

        Http::assertSent(function (HttpRequest $request) {
            $settings = json_decode(base64_decode($request->header('Pronunciation-Assessment')[0]), true);

            return str_starts_with($request->url(), 'https://southeastasia.stt.speech.microsoft.com/speech/recognition/conversation/cognitiveservices/v1?')
                && str_contains($request->url(), 'language=en-US')
                && $request->header('Ocp-Apim-Subscription-Key')[0] === 'test-key'
                && str_starts_with($request->header('Content-Type')[0], 'audio/wav')
                && $settings['ReferenceText'] === 'Hello, my name is Dara.'
                && $settings['GradingSystem'] === 'HundredMark'
                && $settings['EnableMiscue'] === true
                && str_starts_with($request->body(), 'RIFF');
        });
        $this->assertSame(74, SpeakingAttempt::sole()->score);
        $this->assertFalse(SpeakingAttempt::sole()->is_sample);
    }

    public function test_azure_scores_inside_pronunciation_assessment_are_read_too(): void
    {
        $this->useAzure();
        Http::fake(['*' => Http::response($this->azureAnswer(nested: true))]);

        $this->send()
            ->assertCreated()
            ->assertJsonPath('data.score', 74)
            ->assertJsonPath('data.words.2.color', 'red')
            ->assertJsonPath('data.words.2.sounds.0.sound', 'eɪ');
    }

    public function test_azure_not_hearing_anything_asks_to_try_again(): void
    {
        $this->useAzure();
        Http::fake(['*' => Http::response(['RecognitionStatus' => 'InitialSilenceTimeout'])]);

        $this->send()->assertStatus(422)->assertJsonPath('reason', 'not_heard');
        $this->assertSame(0, SpeakingAttempt::count());
    }

    public function test_azure_errors_are_explained_simply(): void
    {
        $this->useAzure();

        Http::fake(['*' => Http::sequence()->push('Unauthorized', 401)->push('Server error', 500)->push('Too many', 429)]);

        $this->send()->assertStatus(503)->assertJsonPath('reason', 'not_set_up'); // wrong key
        $this->send()->assertStatus(503)->assertJsonPath('reason', 'busy'); // Azure down
        $this->send()->assertStatus(503)->assertJsonPath('reason', 'busy');

        $this->assertSame(0, SpeakingAttempt::count());
    }
}
