<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'should-must-have-to',
        'title_en' => 'Should, must, have to',
        'title_km' => 'Should, must, have to (គួរ / ត្រូវតែ)',
        'summary' => 'Give advice and talk about rules: You should rest. You must wear a helmet.',
        'sort_order' => 12,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <table><tbody>
            <tr><th><p>Word</p></th><th><p>Meaning</p></th><th><p>Example</p></th></tr>
            <tr><td><p>should</p></td><td><p>advice — a good idea</p></td><td><p>You should drink more water.</p></td></tr>
            <tr><td><p>shouldn't</p></td><td><p>advice — a bad idea</p></td><td><p>You shouldn't stay up late.</p></td></tr>
            <tr><td><p>must</p></td><td><p>a strong rule, or the speaker feels it is necessary</p></td><td><p>You must wear a helmet.</p></td></tr>
            <tr><td><p>mustn't</p></td><td><p>it is not allowed</p></td><td><p>You mustn't smoke here.</p></td></tr>
            <tr><td><p>have to / has to</p></td><td><p>necessary (often a rule from outside)</p></td><td><p>I have to work on Saturday.</p></td></tr>
            <tr><td><p>don't have to</p></td><td><p>not necessary — you can choose</p></td><td><p>You don't have to come.</p></td></tr>
            </tbody></table>
            <h2>Form</h2>
            <p><strong>should / must + base verb</strong> — same for every person: <em>She should go. He must stop.</em></p>
            <p><strong>have to</strong> changes: I / you / we / they <strong>have to</strong> · he / she / it <strong>has to</strong> · past: <strong>had to</strong></p>
            <p><strong>Questions:</strong> Should I call her? · Do I have to pay? · Does she have to work?</p>
            <h2>Important difference</h2>
            <p><strong>mustn't</strong> = do not do it! · <strong>don't have to</strong> = it is not necessary.</p>
            <p><em>You mustn't park here.</em> (It is not allowed.) · <em>You don't have to bring food.</em> (There is food — but you can if you want.)</p>
            <h2>When to use</h2>
            <ol>
            <li><p><strong>should</strong> — to give advice: <em>You should wear sunscreen.</em></p></li>
            <li><p><strong>must / mustn't</strong> — signs, rules and strong feelings: <em>You must stop at a red light.</em></p></li>
            <li><p><strong>have to</strong> — things that are necessary in daily life: <em>I have to take a bus to work.</em></p></li>
            <li><p><strong>don't have to</strong> — things that are not necessary: <em>You don't have to wear a tie.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ You should to see a doctor. → ✅ You should see a doctor. — no to.</p></li>
            <li><p>❌ She have to work. → ✅ She has to work.</p></li>
            <li><p>❌ He musts go. → ✅ He must go.</p></li>
            <li><p>❌ Yesterday I must work. → ✅ Yesterday I had to work. — past: had to.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>should</strong> = គួរ (ដំបូន្មាន) · <strong>must</strong> = ត្រូវតែ (ច្បាប់តឹងរ៉ឹង) · <strong>have to</strong> = ត្រូវ (ចាំបាច់)។</p>
            <p><strong>mustn't</strong> = ហាមធ្វើ · <strong>don't have to</strong> = មិនចាំបាច់ធ្វើទេ។ ពាក្យទាំងពីរនេះខុសគ្នាខ្លាំង!</p>
            <p>អតីតកាលនៃ must / have to គឺ <strong>had to</strong>។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ You should to see a doctor. → ✅ You should see a doctor.</p></li>
            <li><p>❌ She have to work. → ✅ She has to work.</p></li>
            <li><p>❌ Yesterday I must work. → ✅ Yesterday I had to work.</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['You should see a doctor.', 'អ្នកគួរទៅជួបគ្រូពេទ្យ។'],
        ["You shouldn't eat too much sugar.", 'អ្នកមិនគួរញ៉ាំស្ករច្រើនពេកទេ។'],
        ['You must wear a helmet on a motorbike.', 'អ្នកត្រូវតែពាក់មួកសុវត្ថិភាពពេលជិះម៉ូតូ។'],
        ["Students mustn't use phones during the exam.", 'សិស្សហាមប្រើទូរស័ព្ទពេលប្រឡង។'],
        ['My father has to get up at five every day.', 'ឪពុកខ្ញុំត្រូវក្រោកនៅម៉ោងប្រាំរៀងរាល់ថ្ងៃ។'],
        ["You don't have to pay. It's free.", 'អ្នកមិនចាំបាច់បង់ប្រាក់ទេ។ វាឥតគិតថ្លៃ។'],
        ['Do I have to bring my passport?', 'តើខ្ញុំត្រូវយកលិខិតឆ្លងដែនមកទេ?'],
        ['I had to wait two hours for the bus.', 'ខ្ញុំត្រូវរង់ចាំឡានក្រុងពីរម៉ោង។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Should, must, have to',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'You look tired. You ___ go to bed early.',
                'options' => ['should' => true, 'should to' => false, "mustn't" => false],
                'explanation' => 'Advice: should + base verb.',
                'explanation_km' => 'ដំបូន្មាន៖ should + កិរិយាសព្ទដើម។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'My sister ___ wear a uniform at work.',
                'options' => ['has to' => true, 'have to' => false, 'haves to' => false],
                'explanation' => 'She → has to.',
                'explanation_km' => 'She → has to។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => "It's Sunday tomorrow. I ___ go to school.",
                'options' => ["don't have to" => true, "mustn't" => false, "haven't to" => false],
                'explanation' => 'It is not necessary: don\'t have to.',
                'explanation_km' => 'មិនចាំបាច់៖ don\'t have to។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'You ___ touch the electric wires. It is dangerous!',
                'options' => ["mustn't" => true, "don't have to" => false, 'should' => false],
                'explanation' => 'It is not allowed / dangerous: mustn\'t.',
                'explanation_km' => 'ហាម / គ្រោះថ្នាក់៖ mustn\'t។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Last week I must finish a big project." is a correct sentence.',
                'correct' => false,
                'explanation' => 'Past: had to. Last week I had to finish a big project.',
                'explanation_km' => 'អតីតកាល៖ had to។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Do we have to buy tickets?" is a correct sentence.',
                'correct' => true,
                'explanation' => 'Question: Do + we + have to + verb?',
                'explanation_km' => 'សំណួរ៖ Do + we + have to + កិរិយាសព្ទ?',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'You ___ (not / should) drive so fast.',
                'answers' => ["shouldn't", 'should not'],
                'explanation' => "Negative advice: shouldn't.",
                'explanation_km' => "ដំបូន្មានអវិជ្ជមាន៖ shouldn't។",
            ],
            [
                'type' => 'find_error',
                'prompt' => 'He musts finish his homework tonight.',
                'options' => ['He' => false, 'musts' => true, 'finish his homework' => false, 'tonight.' => false],
                'explanation' => 'Must never takes -s: He must finish.',
                'explanation_km' => 'Must មិនដែលបន្ថែម -s ទេ៖ He must finish។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['You should drink more water.'],
                'explanation' => 'Person + should + base verb + rest.',
                'explanation_km' => 'មនុស្ស + should + កិរិយាសព្ទដើម + ផ្នែកផ្សេង។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => '___ she have to work on Sunday?',
                'options' => ['Does' => true, 'Do' => false, 'Has' => false],
                'explanation' => 'Question with she: Does she have to …?',
                'explanation_km' => 'សំណួរជាមួយ she៖ Does she have to …?',
            ],
        ],
    ],
];
