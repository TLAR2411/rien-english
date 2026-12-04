<?php

namespace Database\Seeders\Learning;

use App\Models\Learning\Level;
use App\Models\Learning\SpeakingSentence;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Starter sentences for speaking practice (T97): short, everyday sentences for A1, A2 and B1,
 * with the Khmer meaning. Only when there are no sentences yet (sentences changed in
 * Admin → Speaking are never overwritten) and only for levels that exist.
 */
class SpeakingSentenceSeeder extends Seeder
{
    /** level code => [English sentence => Khmer meaning] */
    public const SENTENCES = [
        'A1' => [
            'Hello, my name is Dara.' => 'សួស្តី ខ្ញុំឈ្មោះដារ៉ា។',
            'I am a student.' => 'ខ្ញុំជាសិស្ស។',
            'I live in Phnom Penh.' => 'ខ្ញុំរស់នៅភ្នំពេញ។',
            'This is my mother.' => 'នេះគឺជាម្តាយរបស់ខ្ញុំ។',
            'I like rice and fish.' => 'ខ្ញុំចូលចិត្តបាយ និងត្រី។',
            'Thank you very much.' => 'អរគុណច្រើន។',
            'What time is it?' => 'ឥឡូវនេះម៉ោងប៉ុន្មាន?',
            'It is very hot today.' => 'ថ្ងៃនេះក្តៅខ្លាំង។',
        ],
        'A2' => [
            'I went to the market yesterday.' => 'ម្សិលមិញ ខ្ញុំបានទៅផ្សារ។',
            'She usually walks to school.' => 'នាងតែងតែដើរទៅសាលា។',
            'Could you speak more slowly, please?' => 'សូមនិយាយយឺតៗបន្តិចបានទេ?',
            'There are three people in my family.' => 'គ្រួសារខ្ញុំមានមនុស្សបីនាក់។',
            'I think this book is better than that one.' => 'ខ្ញុំគិតថាសៀវភៅនេះល្អជាងសៀវភៅនោះ។',
            'We are going to visit Angkor Wat next month.' => 'ខែក្រោយ យើងនឹងទៅទស្សនាប្រាសាទអង្គរវត្ត។',
        ],
        'B1' => [
            'I have been learning English for two years.' => 'ខ្ញុំបានរៀនភាសាអង់គ្លេសអស់រយៈពេលពីរឆ្នាំហើយ។',
            'If it rains tomorrow, we will stay at home.' => 'បើស្អែកភ្លៀង យើងនឹងនៅផ្ទះ។',
            'The weather in Cambodia is hot for most of the year.' => 'អាកាសធាតុនៅកម្ពុជាក្តៅស្ទើរពេញមួយឆ្នាំ។',
            'Thank you for your help. I really appreciate it.' => 'អរគុណចំពោះជំនួយរបស់អ្នក។ ខ្ញុំពិតជាដឹងគុណណាស់។',
            'Could you tell me how to get to the bus station?' => 'តើអ្នកអាចប្រាប់ខ្ញុំពីរបៀបទៅស្ថានីយ៍ឡានក្រុងបានទេ?',
            'Reading every day helps me learn new words.' => 'ការអានរាល់ថ្ងៃជួយខ្ញុំឱ្យរៀនពាក្យថ្មីៗ។',
        ],
    ];

    public function run(): void
    {
        if (SpeakingSentence::query()->exists()) {
            return;
        }

        $levels = Level::whereIn('code', array_keys(self::SENTENCES))->pluck('id', 'code');

        DB::transaction(function () use ($levels) {
            foreach (self::SENTENCES as $code => $sentences) {
                if (! $levels->has($code)) {
                    continue;
                }
                foreach ($sentences as $text => $km) {
                    SpeakingSentence::create(['level_id' => $levels[$code], 'text' => $text, 'meaning_km' => $km, 'is_active' => true]);
                }
            }
        });
    }
}
