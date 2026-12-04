<?php

namespace App\Services\Learning\Speaking;

use App\Models\Learning\Level;
use App\Models\Learning\SpeakingAttempt;
use App\Models\Learning\SpeakingSentence;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Speaking practice (T97): the sentences of a level with my best score, scoring a recording
 * (through the PronunciationAssessor) and saving the result like a quiz try.
 */
class SpeakingPractice
{
    public function __construct(private readonly PronunciationAssessor $assessor) {}

    /**
     * How tries are scored (T104), from config learning.speaking.driver:
     *   azure   = the recording goes to Azure (only when AZURE_SPEECH_KEY + AZURE_SPEECH_REGION are set)
     *   fake    = the recording gets sample scores (testing)
     *   browser = the browser's own speech recognition writes down the words; Laravel compares them
     *             (free, no key; also used when the driver is azure but no key is set)
     *   null    = off: students only listen
     */
    public static function mode(): ?string
    {
        return match (config('learning.speaking.driver')) {
            'off' => null,
            'fake' => 'fake',
            'azure' => AzurePronunciationAssessor::isSetUp() ? 'azure' : 'browser',
            default => 'browser',
        };
    }

    /** Why tries cannot be scored, or null when they can. */
    public static function notReadyReason(): ?string
    {
        return self::mode() === null ? 'off' : null;
    }

    public static function isSample(): bool
    {
        return self::mode() === 'fake';
    }

    /** Levels that have sentences, in order. */
    public function levels(): Collection
    {
        return Level::query()
            ->whereHas('speakingSentences', fn ($q) => $q->active())
            ->ordered()
            ->get(['id', 'code', 'name', 'name_km']);
    }

    /** The level to show: the one asked, else the student's own level, else the first one with sentences. */
    public function chooseLevel(Collection $levels, User $student, ?string $code): ?Level
    {
        return ($code ? $levels->firstWhere('code', $code) : null)
            ?? $levels->firstWhere('id', $student->level_id)
            ?? $levels->first();
    }

    /** The level's sentences with my best score and number of tries. */
    public function sentences(Level $level, User $student): Collection
    {
        $mine = SpeakingAttempt::query()
            ->where('user_id', $student->id)
            ->selectRaw('speaking_sentence_id, MAX(score) as best_score, COUNT(*) as tries')
            ->groupBy('speaking_sentence_id')
            ->get()
            ->keyBy('speaking_sentence_id');

        return SpeakingSentence::query()
            ->active()
            ->where('level_id', $level->id)
            ->ordered()
            ->get(['id', 'text', 'meaning_km'])
            ->map(fn (SpeakingSentence $s) => [
                'id' => $s->id,
                'text' => $s->text,
                'meaning_km' => $s->meaning_km,
                'best_score' => isset($mine[$s->id]) ? (int) $mine[$s->id]->best_score : null,
                'tries' => isset($mine[$s->id]) ? (int) $mine[$s->id]->tries : 0,
            ]);
    }

    /** Recordings scored today; the daily limit keeps the Azure cost under control. */
    public function triesLeftToday(User $student): int
    {
        $used = SpeakingAttempt::where('user_id', $student->id)->where('created_at', '>=', today())->count();

        return max(0, (int) config('learning.speaking.daily_limit') - $used);
    }

    /**
     * Score a recording and save it.
     *
     * @throws SpeakingFailed
     */
    public function record(User $student, SpeakingSentence $sentence, string $wav): array
    {
        return $this->save($student, $sentence, $this->assessor->assess($wav, $sentence->text));
    }

    /**
     * Browser mode (T104): score the words the browser heard and save it.
     *
     * @param  array<int, string>  $transcripts  the browser's guesses, best first
     *
     * @throws SpeakingFailed when nothing was heard
     */
    public function recordHeard(User $student, SpeakingSentence $sentence, array $transcripts): array
    {
        $transcripts = array_values(array_filter($transcripts, fn ($t) => TranscriptScorer::heardWords((string) $t) !== []));
        if (! $transcripts) {
            throw new SpeakingFailed('No words were heard.', SpeakingFailed::NOT_HEARD);
        }

        return $this->save($student, $sentence, (new TranscriptScorer)->score($sentence->text, $transcripts));
    }

    private function save(User $student, SpeakingSentence $sentence, array $result): array
    {
        $previousBest = SpeakingAttempt::where('user_id', $student->id)->where('speaking_sentence_id', $sentence->id)->max('score');

        $attempt = SpeakingAttempt::create([
            'user_id' => $student->id,
            'speaking_sentence_id' => $sentence->id,
            'score' => $result['score'],
            'accuracy' => $result['accuracy'],
            'fluency' => $result['fluency'],
            'completeness' => $result['completeness'],
            'words' => $result['words'],
            'is_sample' => $result['is_sample'],
            'source' => $result['source'] ?? (self::isSample() ? 'fake' : 'azure'),
        ]);

        return [
            ...$result,
            'id' => $attempt->id,
            'best_score' => max($result['score'], (int) $previousBest),
            'is_new_best' => $previousBest === null || $result['score'] > (int) $previousBest,
            'tries_left_today' => $this->triesLeftToday($student),
        ];
    }

    /** For the Practice tab: sentences practised and my average best score. */
    public function summary(User $student): array
    {
        $best = SpeakingAttempt::query()
            ->where('user_id', $student->id)
            ->selectRaw('MAX(score) as best')
            ->groupBy('speaking_sentence_id')
            ->pluck('best');

        return [
            'sentences' => $best->count(),
            'average' => $best->isEmpty() ? null : (int) round($best->avg()),
        ];
    }
}
