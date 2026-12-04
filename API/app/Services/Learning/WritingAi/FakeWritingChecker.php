<?php

namespace App\Services\Learning\WritingAi;

use App\Models\Learning\WritingSubmission;
use Illuminate\Support\Str;

/**
 * A sample AI result without calling any AI — free, for testing the screens
 * (WRITING_AI_DRIVER=fake). It finds a few common learner mistakes so the
 * result looks real, but it is NOT a real check.
 */
class FakeWritingChecker implements WritingChecker
{
    /** wrong => [right, type, reason, Khmer reason] */
    private const COMMON = [
        'i ' => ['I ', 'punctuation', '"I" is always a capital letter.', '"I" ត្រូវសរសេរជាអក្សរធំជានិច្ច។'],
        'he go ' => ['he goes ', 'grammar', 'With he / she / it, add -s to the verb.', 'ជាមួយ he / she / it ត្រូវបន្ថែម -s ទៅកិរិយាសព្ទ។'],
        'she go ' => ['she goes ', 'grammar', 'With he / she / it, add -s to the verb.', 'ជាមួយ he / she / it ត្រូវបន្ថែម -s ទៅកិរិយាសព្ទ។'],
        'he like ' => ['he likes ', 'grammar', 'With he / she / it, add -s to the verb.', 'ជាមួយ he / she / it ត្រូវបន្ថែម -s ទៅកិរិយាសព្ទ។'],
        'she like ' => ['she likes ', 'grammar', 'With he / she / it, add -s to the verb.', 'ជាមួយ he / she / it ត្រូវបន្ថែម -s ទៅកិរិយាសព្ទ។'],
        'they is ' => ['they are ', 'grammar', 'Use "are" with they.', 'ប្រើ "are" ជាមួយ they។'],
        'i is ' => ['I am ', 'grammar', 'Use "am" with I.', 'ប្រើ "am" ជាមួយ I។'],
        'becuase' => ['because', 'spelling', 'The spelling is "because".', 'សរសេរថា "because"។'],
        'freind' => ['friend', 'spelling', 'The spelling is "friend".', 'សរសេរថា "friend"។'],
        'delicous' => ['delicious', 'spelling', 'The spelling is "delicious".', 'សរសេរថា "delicious"។'],
    ];

    public function check(WritingSubmission $writing): array
    {
        $text = $writing->text;
        $padded = ' '.$text.' ';
        $mistakes = [];
        $corrected = $text;

        foreach (self::COMMON as $wrong => [$right, $type, $reason, $reasonKm]) {
            $position = stripos($padded, ' '.$wrong);
            if ($position === false) {
                continue;
            }
            $original = trim(substr($padded, $position + 1, strlen($wrong)));
            $mistakes[] = ['original' => $original, 'correction' => trim($right), 'type' => $type, 'explanation' => $reason, 'explanation_km' => $reasonKm];
            $corrected = preg_replace('/\b'.preg_quote($original, '/').'\b/', trim($right), $corrected, 1);
        }

        $sentences = max(1, preg_match_all('/[.!?](\s|$)/', $text));
        $grammar = max(40, 95 - 10 * count($mistakes));
        $organisation = $sentences >= 4 ? 85 : 65;

        return WritingCheckResult::clean([
            'score' => (int) round(($grammar + 80 + $organisation + 80) / 4),
            'scores' => ['grammar' => $grammar, 'vocabulary' => 80, 'organisation' => $organisation, 'task' => 80],
            'mistakes' => $mistakes,
            'corrected_text' => $corrected,
            'strengths' => ['You wrote about the topic.', Str::of('You wrote ')->append($sentences, ' sentences.')->toString()],
            'next_steps' => ['Start with a clear topic sentence.', 'Use linking words: First, Also, Finally.'],
            'summary_km' => 'នេះជាលទ្ធផលគំរូ (មិនមែន AI ពិតទេ)។ ល្អណាស់ សូមបន្តសរសេរ!',
        ], $text);
    }
}
