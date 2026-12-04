<?php

namespace App\Http\Requests\Learning\Student;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * A student's recording of a speaking sentence (T97).
 * audio: a WAV file made by the browser — 16 kHz, 16-bit, mono PCM (what Azure needs),
 * at most config learning.speaking.max_kb and max_seconds long, at least half a second.
 */
class SpeakSentenceRequest extends FormRequest
{
    private const SAMPLE_RATE = 16000;

    private const BYTES_PER_SECOND = 32000; // 16 000 samples × 2 bytes, 1 channel

    private const HEADER_BYTES = 44;

    public function rules(): array
    {
        return [
            'audio' => [
                'required',
                'file',
                'mimetypes:audio/wav,audio/x-wav,audio/wave,audio/vnd.wave',
                'max:'.(int) config('learning.speaking.max_kb'),
                $this->plainWav(...),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'audio.required' => 'Please record the sentence first.',
            'audio.mimetypes' => 'The recording must be a WAV file.',
            'audio.max' => 'The recording is too long.',
        ];
    }

    /** The recording's bytes (after validation). */
    public function wav(): string
    {
        return (string) file_get_contents($this->file('audio')->getRealPath());
    }

    /** RIFF / WAVE, PCM, 1 channel, 16 kHz, 16-bit, not too short or long. */
    private function plainWav(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $head = (string) @file_get_contents($value->getRealPath(), false, null, 0, self::HEADER_BYTES);
        if (strlen($head) < self::HEADER_BYTES || substr($head, 0, 4) !== 'RIFF' || substr($head, 8, 4) !== 'WAVE' || substr($head, 12, 4) !== 'fmt ') {
            $fail('The recording must be a WAV file.');

            return;
        }

        $format = unpack('vformat/vchannels/Vrate/Vbyterate/vblock/vbits', substr($head, 20, 16));
        if ($format['format'] !== 1 || $format['channels'] !== 1 || $format['rate'] !== self::SAMPLE_RATE || $format['bits'] !== 16) {
            $fail('The recording must be 16 kHz mono WAV. Please update the page and record again.');

            return;
        }

        $seconds = ($value->getSize() - self::HEADER_BYTES) / self::BYTES_PER_SECOND;
        if ($seconds < 0.5) {
            $fail('The recording is too short. Press record, then say the whole sentence.');
        } elseif ($seconds > (int) config('learning.speaking.max_seconds') + 1) {
            $fail('The recording is too long. Say only the sentence.');
        }
    }
}
