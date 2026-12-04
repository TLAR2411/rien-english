<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'future-will',
        'title_en' => 'Future: will',
        'title_km' => 'អនាគតកាល៖ will (នឹង)',
        'summary' => 'Make quick decisions, promises and guesses about the future: I will help you.',
        'sort_order' => 10,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use <strong>will + base verb</strong> for:</p>
            <ol>
            <li><p><strong>Decisions made now</strong> — <em>The phone is ringing. I'll answer it.</em></p></li>
            <li><p><strong>Promises</strong> — <em>I will call you tonight.</em></p></li>
            <li><p><strong>Offers</strong> — <em>I'll carry your bag.</em></p></li>
            <li><p><strong>Guesses about the future</strong> (often with think / maybe / probably) — <em>I think it will be sunny tomorrow.</em></p></li>
            </ol>
            <p><strong>Will or going to?</strong> Plan made before → going to. Decision made now → will.</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>I will (I'll) help.</p></td><td><p>I will not (won't) help.</p></td><td><p>Will you help?</p></td></tr>
            <tr><td><p>She will (she'll) come.</p></td><td><p>She won't come.</p></td><td><p>Will she come?</p></td></tr>
            </tbody></table>
            <p>Will is the same for every person. After will, use the base verb.</p>
            <h2>When to use</h2>
            <ol>
            <li><p>A decision you make now — <em>I'm thirsty. I'll get some water.</em></p></li>
            <li><p>Promises — <em>I'll pay you back tomorrow.</em></p></li>
            <li><p>Offers — <em>I'll help you carry that.</em></p></li>
            <li><p>Guesses about the future — <em>I think it will be busy tonight.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ She will comes. → ✅ She will come.</p></li>
            <li><p>❌ I will to call you. → ✅ I will call you. — no to.</p></li>
            <li><p>❌ I don't will go. → ✅ I won't go.</p></li>
            <li><p>❌ I think it doesn't rain tomorrow. → ✅ I don't think it will rain tomorrow.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>will + កិរិយាសព្ទដើម</strong> សម្រាប់ការសម្រេចចិត្តភ្លាមៗ ការសន្យា ការផ្តល់ជំនួយ និងការទស្សន៍ទាយ។</p>
            <p>ផែនការដែលបានគិតទុកមុន → <strong>going to</strong>។ សម្រេចចិត្តឥឡូវនេះ → <strong>will</strong>។</p>
            <p>អវិជ្ជមាន៖ <strong>won't</strong> = will not។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ She will comes. → ✅ She will come.</p></li>
            <li><p>❌ I will to call you. → ✅ I will call you.</p></li>
            <li><p>❌ I don't will go. → ✅ I won't go.</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ["I'm hungry. — I'll make you some rice.", 'ខ្ញុំឃ្លាន។ — ខ្ញុំនឹងដាំបាយឱ្យអ្នក។'],
        ['I will call you when I arrive.', 'ខ្ញុំនឹងទូរស័ព្ទទៅអ្នកពេលខ្ញុំទៅដល់។'],
        ["Don't worry. I won't tell anyone.", 'កុំបារម្ភ។ ខ្ញុំនឹងមិនប្រាប់អ្នកណាទេ។'],
        ['I think she will pass the exam.', 'ខ្ញុំគិតថានាងនឹងប្រឡងជាប់។'],
        ['Will you help me with my homework?', 'តើអ្នកនឹងជួយខ្ញុំធ្វើកិច្ចការផ្ទះទេ?'],
        ['It will probably be hot tomorrow.', 'ប្រហែលជាថ្ងៃស្អែកនឹងក្តៅ។'],
        ["I don't think they will come.", 'ខ្ញុំមិនគិតថាពួកគេនឹងមកទេ។'],
        ['The shop will open at nine.', 'ហាងនឹងបើកនៅម៉ោងប្រាំបួន។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Will',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'It is dark here. — I ___ turn on the light.',
                'options' => ["'ll" => true, "'m going" => false, 'am' => false],
                'explanation' => 'A decision made now: will.',
                'explanation_km' => 'ការសម្រេចចិត្តឥឡូវនេះ៖ will។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'My brother will ___ us at the airport.',
                'options' => ['meet' => true, 'meets' => false, 'to meet' => false],
                'explanation' => 'After will, use the base verb.',
                'explanation_km' => 'បន្ទាប់ពី will ប្រើកិរិយាសព្ទដើម។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'I promise I ___ be late again.',
                'options' => ["won't" => true, "don't" => false, "willn't" => false],
                'explanation' => "Negative of will: won't.",
                'explanation_km' => "អវិជ្ជមាននៃ will៖ won't។",
            ],
            [
                'type' => 'true_false',
                'prompt' => '"I will to visit you next week." is a correct sentence.',
                'correct' => false,
                'explanation' => 'No to after will: I will visit you.',
                'explanation_km' => 'គ្មាន to បន្ទាប់ពី will៖ I will visit you។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"I think Cambodia will win the match." is a correct sentence.',
                'correct' => true,
                'explanation' => 'A guess about the future: I think … will.',
                'explanation_km' => 'ការទស្សន៍ទាយ៖ I think … will។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => '___ you marry me?',
                'answers' => ['Will'],
                'explanation' => 'Question: Will + person + verb?',
                'explanation_km' => 'សំណួរ៖ Will + មនុស្ស + កិរិយាសព្ទ?',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ["I don't think it will rain."],
                'explanation' => "I don't think + will (not: I think it won't).",
                'explanation_km' => "I don't think + will។",
            ],
            [
                'type' => 'find_error',
                'prompt' => 'Don\'t worry, she will helps you.',
                'options' => ["Don't worry," => false, 'she' => false, 'will helps' => true, 'you.' => false],
                'explanation' => 'After will, no -s: will help.',
                'explanation_km' => 'បន្ទាប់ពី will គ្មាន -s ទេ៖ will help។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Your bag looks heavy. I ___ carry it for you.',
                'options' => ['\'ll' => true, '\'m' => false, 'am going' => false],
                'explanation' => 'An offer made now: will.',
                'explanation_km' => 'ការផ្តល់ជំនួយភ្លាមៗ៖ will។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'I promise I ___ (call) you tomorrow.',
                'answers' => ['will call', '\'ll call'],
                'explanation' => 'Promise: will + base verb.',
                'explanation_km' => 'ការសន្យា៖ will + កិរិយាសព្ទដើម។',
            ],
        ],
    ],
];
