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
     * Can recordings be scored now?
     *   null         = yes
     *   "off"        = SPEAKING_DRIVER=off (students only listen)
     *   "not_set_up" = SPEAKING_DRIVER=azure without AZURE_SPEECH_KEY / AZURE_SPEECH_REGION
     */
    public static function notReadyReason(): ?string
    {
        return match (config('learning.speaking.driver')) {
            'fake' => null,
            'azure' => AzurePronunciationAssessor::isSetUp() ? null : SpeakingFailed::NOT_SET_UP,
            default => 'off',
        };
    }

    public static function isSample(): bool
    {
        return config('learning.speaking.driver') === 'fake';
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
        $previousBest = SpeakingAttempt::where('user_id', $student->id)->where('speaking_sentence_id', $sentence->id)->max('score');

        $result = $this->assessor->assess($wav, $sentence->text);

        $attempt = SpeakingAttempt::create([
            'user_id' => $student->id,
            'speaking_sentence_id' => $sentence->id,
            'score' => $result['score'],
            'accuracy' => $result['accuracy'],
            'fluency' => $result['fluency'],
            'completeness' => $result['completeness'],
            'words' => $result['words'],
            'is_sample' => $result['is_sample'],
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
