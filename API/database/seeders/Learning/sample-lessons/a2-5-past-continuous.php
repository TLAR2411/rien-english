<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'past-continuous',
        'title_en' => 'Past Continuous',
        'title_km' => 'អតីតកាលបន្ត (Past Continuous)',
        'summary' => 'Describe what was happening at a time in the past: I was sleeping when you called.',
        'sort_order' => 5,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use the <strong>Past Continuous</strong> for an action that was in progress at a time in the past.</p>
            <p>It is often used with the Past Simple: a long action (Past Continuous) is stopped by a short action (Past Simple).</p>
            <p><em>I was cooking (long action) when the phone rang (short action).</em></p>
            <h2>Form</h2>
            <p><strong>was / were + verb-ing</strong></p>
            <table><tbody>
            <tr><th><p></p></th><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>I / he / she / it</p></td><td><p>He was working.</p></td><td><p>He wasn't working.</p></td><td><p>Was he working?</p></td></tr>
            <tr><td><p>you / we / they</p></td><td><p>They were working.</p></td><td><p>They weren't working.</p></td><td><p>Were they working?</p></td></tr>
            </tbody></table>
            <h2>When to use</h2>
            <ol>
            <li><p>At a time in the past — <em>At 8 p.m. yesterday I was watching TV.</em></p></li>
            <li><p>A long action stopped by a short one (when) — <em>She was walking home when it started to rain.</em></p></li>
            <li><p>Two long actions at the same time (while) — <em>While I was studying, my brother was playing games.</em></p></li>
            <li><p>Background in a story — <em>The sun was shining and birds were singing.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ I was sleep when you called. → ✅ I was sleeping when you called.</p></li>
            <li><p>❌ They was playing football. → ✅ They were playing football.</p></li>
            <li><p>❌ When I was walking, I was seeing an accident. → ✅ … I saw an accident. — short action: Past Simple.</p></li>
            <li><p>❌ While I studied, she was cooking. → ✅ While I was studying, she was cooking.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>was / were + កិរិយាសព្ទ-ing</strong> សម្រាប់សកម្មភាពដែល «កំពុង» កើតឡើងនៅពេលណាមួយក្នុងអតីតកាល។</p>
            <p>សកម្មភាពវែង (Past Continuous) ត្រូវបានរំខានដោយសកម្មភាពខ្លី (Past Simple)៖ <em>I was cooking when the phone rang.</em> = ខ្ញុំកំពុងធ្វើម្ហូប ពេលទូរស័ព្ទរោទ៍។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I was sleep → ✅ I was sleeping</p></li>
            <li><p>❌ They was playing → ✅ They were playing</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I was sleeping when you called me.', 'ខ្ញុំកំពុងដេក ពេលអ្នកទូរស័ព្ទមកខ្ញុំ។'],
        ['At nine o\'clock last night, we were having dinner.', 'នៅម៉ោងប្រាំបួនយប់មិញ យើងកំពុងញ៉ាំអាហារពេលល្ងាច។'],
        ['She was riding her motorbike when it started to rain.', 'នាងកំពុងជិះម៉ូតូ ពេលមេឃចាប់ផ្តើមភ្លៀង។'],
        ['While I was studying, my sister was watching TV.', 'ខណៈពេលខ្ញុំកំពុងរៀន ប្អូនស្រីខ្ញុំកំពុងមើលទូរទស្សន៍។'],
        ["He wasn't listening to the teacher.", 'គាត់មិនបានស្តាប់គ្រូទេ។'],
        ['What were you doing at 10 a.m.?', 'តើអ្នកកំពុងធ្វើអ្វីនៅម៉ោង១០ព្រឹក?'],
        ['The children were playing when the lights went out.', 'ក្មេងៗកំពុងលេង ពេលភ្លើងរលត់។'],
        ['I saw an accident while I was driving to work.', 'ខ្ញុំបានឃើញគ្រោះថ្នាក់ ខណៈពេលខ្ញុំកំពុងបើកឡានទៅធ្វើការ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Past Continuous',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'At 7 a.m. yesterday, I ___ breakfast.',
                'options' => ['was eating' => true, 'were eating' => false, 'was eat' => false],
                'explanation' => 'I + was + verb-ing.',
                'explanation_km' => 'I + was + កិរិយាសព្ទ-ing។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'We were walking in the park when we ___ a snake.',
                'options' => ['saw' => true, 'were seeing' => false, 'see' => false],
                'explanation' => 'The short action uses the Past Simple: saw.',
                'explanation_km' => 'សកម្មភាពខ្លីប្រើ Past Simple៖ saw។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => '___ I was cooking, my husband was cleaning the house.',
                'options' => ['While' => true, 'When' => false, 'During' => false],
                'explanation' => 'Two long actions at the same time: while.',
                'explanation_km' => 'សកម្មភាពវែងពីរក្នុងពេលតែមួយ៖ while។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"They was waiting for the bus." is a correct sentence.',
                'correct' => false,
                'explanation' => 'They + were: They were waiting.',
                'explanation_km' => 'They + were៖ They were waiting។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"What were you doing when I called?" is a correct sentence.',
                'correct' => true,
                'explanation' => 'Question: What + were + you + verb-ing?',
                'explanation_km' => 'សំណួរ៖ What + were + you + កិរិយាសព្ទ-ing?',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'The baby ___ (cry) when her mother came home.',
                'answers' => ['was crying'],
                'explanation' => 'Long action in the past: was crying.',
                'explanation_km' => 'សកម្មភាពវែងក្នុងអតីតកាល៖ was crying។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['I was reading when the lights went out.'],
                'explanation' => 'Long action (was + -ing) + when + short action (Past Simple).',
                'explanation_km' => 'សកម្មភាពវែង + when + សកម្មភាពខ្លី។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'She was study when her friend arrived.',
                'options' => ['She' => false, 'was study' => true, 'when her friend' => false, 'arrived.' => false],
                'explanation' => 'Add -ing: was studying.',
                'explanation_km' => 'បន្ថែម -ing៖ was studying។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'It ___ when I left home.',
                'options' => ['was raining' => true, 'were raining' => false, 'rained' => false],
                'explanation' => 'A long action in progress: was + verb-ing.',
                'explanation_km' => 'សកម្មភាពវែងដែលកំពុងកើតឡើង៖ was + កិរិយាសព្ទ-ing។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'We ___ (not / watch) TV when the power went off.',
                'answers' => ['weren\'t watching', 'were not watching'],
                'explanation' => 'Negative: weren\'t + verb-ing.',
                'explanation_km' => 'អវិជ្ជមាន៖ weren\'t + កិរិយាសព្ទ-ing។',
            ],
        ],
    ],
];
