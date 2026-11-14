<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-real-life',

    'lesson' => [
        'slug' => 'first-conditional',
        'title_en' => 'First conditional: If it rains, …',
        'title_km' => 'ប្រយោគលក្ខខណ្ឌទី១៖ If it rains, …',
        'summary' => 'Talk about real possible situations and their results: If it rains, I will stay home.',
        'sort_order' => 3,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use the <strong>first conditional</strong> for a real situation that is possible in the future, and its result.</p>
            <p>In Khmer we say <em>បើមេឃភ្លៀង ខ្ញុំនឹងនៅផ្ទះ</em>. In English: <em>If it rains, I will stay at home.</em></p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>If part (condition)</p></th><th><p>Result part</p></th></tr>
            <tr><td><p>If + Present Simple</p></td><td><p>will / won't + base verb</p></td></tr>
            <tr><td><p>If you study hard,</p></td><td><p>you will pass the exam.</p></td></tr>
            <tr><td><p>If it doesn't rain,</p></td><td><p>we'll go to the beach.</p></td></tr>
            </tbody></table>
            <p><strong>Order:</strong> The if part can come first or second. Use a comma only when <em>if</em> comes first.</p>
            <p><em>If I see him, I'll tell him.</em> = <em>I'll tell him if I see him.</em></p>
            <p><strong>Unless</strong> = if … not: <em>Unless you hurry, you will miss the bus.</em></p>
            <h2>When to use</h2>
            <ol>
            <li><p>Real possible situations in the future — <em>If I finish early, I'll call you.</em></p></li>
            <li><p>Warnings — <em>If you touch that, you'll get hurt.</em></p></li>
            <li><p>Promises and plans that depend on something — <em>If you pass the exam, we'll have a party.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ If it will rain, I will stay home. → ✅ If it rains, I will stay home. — no will in the if part.</p></li>
            <li><p>❌ If you will come, I cook. → ✅ If you come, I will cook.</p></li>
            <li><p>❌ If she don't hurry, she will be late. → ✅ If she doesn't hurry, she will be late.</p></li>
            <li><p>❌ Unless you don't study, you will fail. → ✅ Unless you study, you will fail.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>ប្រយោគលក្ខខណ្ឌទី១ សម្រាប់ស្ថានភាពពិតដែលអាចកើតឡើងនៅអនាគត។</p>
            <p>រូបមន្ត៖ <strong>If + Present Simple, will + កិរិយាសព្ទដើម</strong>។</p>
            <p>សំខាន់៖ កុំប្រើ <strong>will</strong> នៅក្នុងផ្នែក <em>if</em>។</p>
            <p><strong>unless</strong> = បើមិន…</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ If it will rain → ✅ If it rains</p></li>
            <li><p>❌ Unless you don't study → ✅ Unless you study</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['If it rains, I will stay at home.', 'បើមេឃភ្លៀង ខ្ញុំនឹងនៅផ្ទះ។'],
        ['If you study hard, you will pass the exam.', 'បើអ្នករៀនខំប្រឹង អ្នកនឹងប្រឡងជាប់។'],
        ["If I have time, I'll call you.", 'បើខ្ញុំមានពេល ខ្ញុំនឹងទូរស័ព្ទទៅអ្នក។'],
        ["She won't come if you don't invite her.", 'នាងនឹងមិនមកទេ បើអ្នកមិនអញ្ជើញនាង។'],
        ['What will you do if you lose your job?', 'តើអ្នកនឹងធ្វើអ្វី បើអ្នកបាត់បង់ការងារ?'],
        ['If we leave now, we will catch the bus.', 'បើយើងចេញឥឡូវ យើងនឹងទាន់ឡានក្រុង។'],
        ['Unless you hurry, you will be late.', 'បើអ្នកមិនប្រញាប់ទេ អ្នកនឹងយឺត។'],
        ['If the price is good, I will buy it.', 'បើតម្លៃល្អ ខ្ញុំនឹងទិញវា។'],
    ],

    'quiz' => [
        'title' => 'Quiz: First conditional',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'If it ___ tomorrow, we will go to Kep.',
                'options' => ["doesn't rain" => true, "won't rain" => false, "didn't rain" => false],
                'explanation' => 'If part: Present Simple, not will.',
                'explanation_km' => 'ផ្នែក if៖ Present Simple មិនមែន will ទេ។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'If you eat too much sugar, you ___ sick.',
                'options' => ['will get' => true, 'get will' => false, 'got' => false],
                'explanation' => 'Result part: will + base verb.',
                'explanation_km' => 'ផ្នែកលទ្ធផល៖ will + កិរិយាសព្ទដើម។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => '___ you leave now, you will miss the train.',
                'options' => ['Unless' => true, 'If' => false, 'When' => false],
                'explanation' => 'Unless = if … not: if you do not leave now.',
                'explanation_km' => 'Unless = បើមិន…៖ បើអ្នកមិនចេញឥឡូវ។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"If I will see her, I will tell her." is a correct sentence.',
                'correct' => false,
                'explanation' => 'No will in the if part: If I see her, I will tell her.',
                'explanation_km' => 'គ្មាន will ក្នុងផ្នែក if៖ If I see her, I will tell her។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"I will help you if you need me." is a correct sentence.',
                'correct' => true,
                'explanation' => 'The if part can come second — no comma.',
                'explanation_km' => 'ផ្នែក if អាចនៅខាងក្រោយ — គ្មានក្បៀស។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'If she ___ (miss) the bus, she will take a taxi.',
                'answers' => ['misses'],
                'explanation' => 'If + Present Simple; she → misses.',
                'explanation_km' => 'If + Present Simple; she → misses។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ["If you are tired, I'll drive."],
                'explanation' => 'If + Present Simple, + will + verb.',
                'explanation_km' => 'If + Present Simple, + will + កិរិយាសព្ទ។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'If he will call, I will answer.',
                'options' => ['If' => false, 'he will call,' => true, 'I will' => false, 'answer.' => false],
                'explanation' => 'Use Present Simple after if: If he calls.',
                'explanation_km' => 'ប្រើ Present Simple បន្ទាប់ពី if៖ If he calls។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'If you don\'t wear a helmet, the police ___ you.',
                'options' => ['will stop' => true, 'stop will' => false, 'stopped' => false],
                'explanation' => 'Result part: will + base verb.',
                'explanation_km' => 'ផ្នែកលទ្ធផល៖ will + កិរិយាសព្ទដើម។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'If it ___ (be) sunny tomorrow, we will go swimming.',
                'answers' => ['is'],
                'explanation' => 'If + Present Simple: is.',
                'explanation_km' => 'If + Present Simple៖ is។',
            ],
        ],
    ],
];
