<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'superlatives',
        'title_en' => 'Superlatives: the biggest, the most beautiful',
        'title_km' => 'ថ្នាក់អតិបរមា៖ the biggest, the most beautiful',
        'summary' => 'Say which one is number one in a group: the tallest boy, the most famous temple.',
        'sort_order' => 8,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use <strong>superlatives</strong> to compare one thing with all the others in a group. We always use <strong>the</strong> before it.</p>
            <p>In Khmer we say <em>ធំជាងគេ</em> or <em>ធំបំផុត</em>. In English: <em>the biggest</em>.</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>Adjective</p></th><th><p>Comparative</p></th><th><p>Superlative</p></th></tr>
            <tr><td><p>tall</p></td><td><p>taller</p></td><td><p>the tallest</p></td></tr>
            <tr><td><p>nice</p></td><td><p>nicer</p></td><td><p>the nicest</p></td></tr>
            <tr><td><p>big</p></td><td><p>bigger</p></td><td><p>the biggest</p></td></tr>
            <tr><td><p>happy</p></td><td><p>happier</p></td><td><p>the happiest</p></td></tr>
            <tr><td><p>beautiful</p></td><td><p>more beautiful</p></td><td><p>the most beautiful</p></td></tr>
            <tr><td><p>good</p></td><td><p>better</p></td><td><p>the best</p></td></tr>
            <tr><td><p>bad</p></td><td><p>worse</p></td><td><p>the worst</p></td></tr>
            </tbody></table>
            <p><strong>After a superlative:</strong> use <strong>in</strong> for places and groups (<em>in Cambodia, in my class</em>), and <strong>of</strong> for time and numbers (<em>of the year, of all</em>).</p>
            <h2>When to use</h2>
            <ol>
            <li><p>Number one in a group — <em>She is the best student in the class.</em></p></li>
            <li><p>Number one in a place — <em>It is the biggest market in Phnom Penh.</em></p></li>
            <li><p>Your experience — <em>It was the most beautiful day of my life.</em></p></li>
            <li><p>Questions with which / who — <em>Who is the oldest person in your family?</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ He is tallest boy in my class. → ✅ He is the tallest boy in my class. — do not forget the.</p></li>
            <li><p>❌ the most big → ✅ the biggest</p></li>
            <li><p>❌ the best of Cambodia → ✅ the best in Cambodia</p></li>
            <li><p>❌ the goodest → ✅ the best</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>ដើម្បីនិយាយថារបស់មួយ «ជាងគេ» ក្នុងក្រុម៖ <strong>the</strong> + គុណនាម + <strong>-est</strong> (the biggest) ឬ <strong>the most</strong> + គុណនាមវែង (the most beautiful)។</p>
            <p>ពិសេស៖ good → the best (ល្អបំផុត), bad → the worst (អាក្រក់បំផុត)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ He is tallest boy. → ✅ He is the tallest boy. — កុំភ្លេច the។</p></li>
            <li><p>❌ the best of Cambodia → ✅ the best in Cambodia</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['Angkor Wat is the most famous temple in Cambodia.', 'អង្គរវត្តគឺជាប្រាសាទល្បីជាងគេនៅកម្ពុជា។'],
        ['The Mekong is the longest river in Southeast Asia.', 'ទន្លេមេគង្គគឺជាទន្លេវែងជាងគេនៅអាស៊ីអាគ្នេយ៍។'],
        ['Dara is the tallest student in our class.', 'ដារ៉ាគឺជាសិស្សខ្ពស់ជាងគេក្នុងថ្នាក់យើង។'],
        ['April is the hottest month of the year.', 'ខែមេសាគឺជាខែក្តៅជាងគេប្រចាំឆ្នាំ។'],
        ['This is the best restaurant in town.', 'នេះគឺជាភោជនីយដ្ឋានល្អបំផុតក្នុងទីក្រុង។'],
        ['It was the worst day of my life.', 'វាជាថ្ងៃអាក្រក់បំផុតក្នុងជីវិតខ្ញុំ។'],
        ['My grandmother is the oldest person in the village.', 'យាយខ្ញុំគឺជាមនុស្សចាស់ជាងគេក្នុងភូមិ។'],
        ['Which is the cheapest phone?', 'តើទូរស័ព្ទមួយណាថោកជាងគេ?'],
    ],

    'quiz' => [
        'title' => 'Quiz: Superlatives',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'Mount Everest is ___ mountain in the world.',
                'options' => ['the highest' => true, 'highest' => false, 'the most high' => false],
                'explanation' => 'Short adjective: the + -est.',
                'explanation_km' => 'គុណនាមខ្លី៖ the + -est។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'She is ___ singer in Cambodia.',
                'options' => ['the most popular' => true, 'the popularest' => false, 'most popular' => false],
                'explanation' => 'Long adjective: the most + adjective.',
                'explanation_km' => 'គុណនាមវែង៖ the most + គុណនាម។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'This is the best café ___ Kampot.',
                'options' => ['in' => true, 'of' => false, 'at' => false],
                'explanation' => 'Places: in.',
                'explanation_km' => 'ទីកន្លែង៖ in។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"It is the goodest book I have." is a correct sentence.',
                'correct' => false,
                'explanation' => 'good → the best.',
                'explanation_km' => 'good → the best។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Today is the happiest day of my life." is a correct sentence.',
                'correct' => true,
                'explanation' => 'happy → the happiest; of my life.',
                'explanation_km' => 'happy → the happiest; of my life។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Who is the ___ (fast) runner in your school?',
                'answers' => ['fastest'],
                'explanation' => 'Short adjective: + est.',
                'explanation_km' => 'គុណនាមខ្លី៖ + est។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'That was the ___ (bad) film I have seen.',
                'answers' => ['worst'],
                'explanation' => 'bad → worse → the worst.',
                'explanation_km' => 'bad → worse → the worst។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'He is richest man in our village.',
                'options' => ['He is' => false, 'richest' => true, 'man' => false, 'in our village.' => false],
                'explanation' => 'Superlatives need the: the richest.',
                'explanation_km' => 'ថ្នាក់អតិបរមាត្រូវការ the៖ the richest។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['This is the most expensive hotel in town.'],
                'explanation' => 'the most + long adjective + noun + in + place.',
                'explanation_km' => 'the most + គុណនាមវែង + នាម + in + ទីកន្លែង។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'December is the ___ month of the year in Cambodia.',
                'options' => ['coolest' => true, 'most cool' => false, 'cooler' => false],
                'explanation' => 'Short adjective: the + -est.',
                'explanation_km' => 'គុណនាមខ្លី៖ the + -est។',
            ],
        ],
    ],
];
