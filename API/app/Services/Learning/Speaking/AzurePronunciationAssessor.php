<?php

namespace App\Services\Learning\Speaking;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Real scoring with Azure AI Speech → Pronunciation Assessment (T97), with the
 * "speech to text REST API for short audio" (recordings up to 60 seconds).
 * The key and region are in .env (AZURE_SPEECH_KEY, AZURE_SPEECH_REGION), never in code.
 */
class AzurePronunciationAssessor implements PronunciationAssessor
{
    public static function isSetUp(): bool
    {
        return filled(config('services.azure_speech.key')) && filled(config('services.azure_speech.region'));
    }

    public function assess(string $wav, string $sentence): array
    {
        if (! self::isSetUp()) {
            throw new SpeakingFailed('AZURE_SPEECH_KEY or AZURE_SPEECH_REGION is not set in .env', SpeakingFailed::NOT_SET_UP);
        }

        $region = preg_replace('/[^a-z0-9]/', '', strtolower((string) config('services.azure_speech.region')));
        $url = "https://{$region}.stt.speech.microsoft.com/speech/recognition/conversation/cognitiveservices/v1";

        try {
            $response = Http::withHeaders([
                'Ocp-Apim-Subscription-Key' => (string) config('services.azure_speech.key'),
                'Pronunciation-Assessment' => base64_encode(json_encode([
                    'ReferenceText' => $sentence,
                    'GradingSystem' => 'HundredMark',
                    'Granularity' => 'Phoneme',
                    'Dimension' => 'Comprehensive',
                    'EnableMiscue' => true,
                    'PhonemeAlphabet' => 'IPA',
                ], JSON_UNESCAPED_UNICODE)),
                'Accept' => 'application/json',
            ])
                ->timeout((int) config('learning.speaking.timeout'))
                ->withQueryParameters(['language' => config('learning.speaking.language'), 'format' => 'detailed'])
                ->withBody($wav, 'audio/wav; codecs=audio/pcm; samplerate=16000')
                ->post($url);
        } catch (ConnectionException $e) {
            throw new SpeakingFailed('Azure Speech cannot be reached: '.$e->getMessage(), SpeakingFailed::BUSY, $e);
        }

        if (in_array($response->status(), [401, 403], true)) {
            Log::warning('Speaking practice: Azure refused the key (check AZURE_SPEECH_KEY and AZURE_SPEECH_REGION).', ['status' => $response->status()]);

            throw new SpeakingFailed('Azure Speech refused the key or region.', SpeakingFailed::NOT_SET_UP);
        }
        if ($response->status() === 429 || $response->serverError()) {
            throw new SpeakingFailed('Azure Speech is busy (HTTP '.$response->status().').', SpeakingFailed::BUSY);
        }
        if ($response->failed()) {
            Log::warning('Speaking practice: Azure answered with an error.', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            throw new SpeakingFailed('Azure Speech error (HTTP '.$response->status().').', SpeakingFailed::BUSY);
        }

        $json = $response->json();
        $best = $json['NBest'][0] ?? null;
        if (($json['RecognitionStatus'] ?? null) !== 'Success' || ! is_array($best) || empty($best['Words'])) {
            throw new SpeakingFailed('No speech was heard ('.($json['RecognitionStatus'] ?? 'no status').').', SpeakingFailed::NOT_HEARD);
        }

        return PronunciationResult::make($best, $sentence);
    }
}
