<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'comparatives',
        'title_en' => 'Comparatives: bigger, more expensive',
        'title_km' => 'ការប្រៀបធៀប៖ bigger, more expensive',
        'summary' => 'Compare two things: Phnom Penh is bigger than Kampot.',
        'sort_order' => 7,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use <strong>comparatives</strong> to compare two people or things. We usually add <strong>than</strong> after the comparative.</p>
            <p>In Khmer we say <em>ធំជាង</em>. In English: <em>bigger than</em>.</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>Adjective</p></th><th><p>Rule</p></th><th><p>Example</p></th></tr>
            <tr><td><p>Short (1 syllable)</p></td><td><p>+ er</p></td><td><p>old → older, cheap → cheaper</p></td></tr>
            <tr><td><p>Ends in -e</p></td><td><p>+ r</p></td><td><p>nice → nicer, large → larger</p></td></tr>
            <tr><td><p>Short vowel + consonant</p></td><td><p>double + er</p></td><td><p>big → bigger, hot → hotter</p></td></tr>
            <tr><td><p>Ends in -y</p></td><td><p>y → ier</p></td><td><p>easy → easier, busy → busier</p></td></tr>
            <tr><td><p>Long (2+ syllables)</p></td><td><p>more + adjective</p></td><td><p>more expensive, more beautiful</p></td></tr>
            <tr><td><p>Special</p></td><td><p>—</p></td><td><p>good → better, bad → worse, far → farther</p></td></tr>
            </tbody></table>
            <p><strong>Not as … as:</strong> <em>Kampot is not as big as Phnom Penh.</em></p>
            <h2>When to use</h2>
            <ol>
            <li><p>To compare two people — <em>My sister is taller than me.</em></p></li>
            <li><p>To compare two places or things — <em>Kep is quieter than Phnom Penh.</em></p></li>
            <li><p>To talk about change — <em>My English is better now.</em></p></li>
            <li><p>To say two things are not the same — <em>The bus is not as fast as the plane.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ My house is more big than yours. → ✅ My house is bigger than yours.</p></li>
            <li><p>❌ She is taller from me. → ✅ She is taller than me. — use than.</p></li>
            <li><p>❌ This phone is gooder. → ✅ This phone is better.</p></li>
            <li><p>❌ It is more cheaper. → ✅ It is cheaper. — do not use more and -er together.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>ដើម្បីប្រៀបធៀបរបស់ពីរ៖ គុណនាមខ្លី + <strong>-er</strong> + <strong>than</strong> (bigger than = ធំជាង)។ គុណនាមវែង៖ <strong>more</strong> + គុណនាម + <strong>than</strong>។</p>
            <p>ពិសេស៖ good → better (ល្អជាង), bad → worse (អាក្រក់ជាង)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ more big → ✅ bigger</p></li>
            <li><p>❌ taller from me → ✅ taller than me</p></li>
            <li><p>❌ more cheaper → ✅ cheaper</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['Phnom Penh is bigger than Battambang.', 'ភ្នំពេញធំជាងបាត់ដំបង។'],
        ['My brother is older than me.', 'បងប្រុសខ្ញុំចាស់ជាងខ្ញុំ។'],
        ['April is hotter than December.', 'ខែមេសាក្តៅជាងខែធ្នូ។'],
        ['English is easier than I thought.', 'ភាសាអង់គ្លេសងាយជាងអ្វីដែលខ្ញុំគិត។'],
        ['A car is more expensive than a motorbike.', 'ឡានថ្លៃជាងម៉ូតូ។'],
        ['Your idea is better than mine.', 'គំនិតរបស់អ្នកល្អជាងរបស់ខ្ញុំ។'],
        ['The traffic is worse today.', 'ចរាចរណ៍ថ្ងៃនេះអាក្រក់ជាង។'],
        ['This market is not as busy as Central Market.', 'ផ្សារនេះមិនមមាញឹកដូចផ្សារធំថ្មីទេ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Comparatives',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'An elephant is ___ than a dog.',
                'options' => ['bigger' => true, 'more big' => false, 'biger' => false],
                'explanation' => 'big → bigger (double the g).',
                'explanation_km' => 'big → bigger (បន្ថែម g មួយទៀត)។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'This hotel is ___ than that one.',
                'options' => ['more comfortable' => true, 'comfortabler' => false, 'more comfortabler' => false],
                'explanation' => 'Long adjective: more + adjective.',
                'explanation_km' => 'គុណនាមវែង៖ more + គុណនាម។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'My English is ___ now than last year.',
                'options' => ['better' => true, 'gooder' => false, 'more good' => false],
                'explanation' => 'good → better.',
                'explanation_km' => 'good → better។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"She is taller from her sister." is a correct sentence.',
                'correct' => false,
                'explanation' => 'Use than: taller than her sister.',
                'explanation_km' => 'ប្រើ than៖ taller than her sister។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Today is busier than yesterday." is a correct sentence.',
                'correct' => true,
                'explanation' => 'busy → busier (y → ier).',
                'explanation_km' => 'busy → busier (y → ier)។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Mangoes are ___ (cheap) in the summer.',
                'answers' => ['cheaper'],
                'explanation' => 'Short adjective: + er.',
                'explanation_km' => 'គុណនាមខ្លី៖ + er។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['The river is wider than the road.'],
                'explanation' => 'Thing + is + comparative + than + thing.',
                'explanation_km' => 'វត្ថុ + is + ការប្រៀបធៀប + than + វត្ថុ។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'Gold is more cheaper than silver.',
                'options' => ['Gold' => false, 'is' => false, 'more cheaper' => true, 'than silver.' => false],
                'explanation' => 'Do not use more with -er. And gold is more expensive!',
                'explanation_km' => 'កុំប្រើ more ជាមួយ -er។ ហើយមាសថ្លៃជាង!',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The weather today is ___ than yesterday.',
                'options' => ['worse' => true, 'badder' => false, 'more bad' => false],
                'explanation' => 'bad → worse.',
                'explanation_km' => 'bad → worse។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'This test is ___ (easy) than the last one.',
                'answers' => ['easier'],
                'explanation' => 'easy → easier (y → ier).',
                'explanation_km' => 'easy → easier (y → ier)។',
            ],
        ],
    ],
];
