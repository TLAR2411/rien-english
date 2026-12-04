<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-beginners',

    'lesson' => [
        'slug' => 'prepositions-of-place',
        'title_en' => 'In, on, under, next to',
        'title_km' => 'ធ្នាក់ទីកន្លែង៖ in, on, under, next to',
        'summary' => 'Say where things are: The cat is under the table.',
        'sort_order' => 13,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p><strong>Prepositions of place</strong> are small words that tell us where something is.</p>
            <table><tbody>
            <tr><th><p>Word</p></th><th><p>Meaning</p></th><th><p>Example</p></th></tr>
            <tr><td><p>in</p></td><td><p>inside something</p></td><td><p>The phone is in my bag.</p></td></tr>
            <tr><td><p>on</p></td><td><p>touching the top of something</p></td><td><p>The book is on the desk.</p></td></tr>
            <tr><td><p>under</p></td><td><p>below something</p></td><td><p>The cat is under the bed.</p></td></tr>
            <tr><td><p>next to</p></td><td><p>at the side of</p></td><td><p>The bank is next to the market.</p></td></tr>
            <tr><td><p>between</p></td><td><p>in the middle of two things</p></td><td><p>I sit between Dara and Sok.</p></td></tr>
            <tr><td><p>in front of</p></td><td><p>before (the front side)</p></td><td><p>The car is in front of the house.</p></td></tr>
            <tr><td><p>behind</p></td><td><p>at the back of</p></td><td><p>The garden is behind the house.</p></td></tr>
            </tbody></table>
            <h2>Form</h2>
            <p><strong>thing + is / are + preposition + place</strong> — <em>The keys are on the table.</em></p>
            <p><strong>Where is / are …?</strong> — <em>Where is my pen? It's in your bag.</em></p>
            <h2>When to use</h2>
            <ol>
            <li><p>To say where a thing is — <em>The keys are on the table.</em></p></li>
            <li><p>To answer "Where …?" — <em>Where is the cat? It's under the bed.</em></p></li>
            <li><p>To give directions — <em>The bank is next to the market.</em></p></li>
            <li><p>To say where you live — <em>I live in Siem Reap.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ The book is in the table. → ✅ The book is on the table. — on top = on.</p></li>
            <li><p>❌ The bank is next the school. → ✅ The bank is next to the school. — next to.</p></li>
            <li><p>❌ The cat under the chair. → ✅ The cat is under the chair. — do not forget is.</p></li>
            <li><p>❌ I live at Phnom Penh. → ✅ I live in Phnom Penh. — cities and countries: in.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>in</strong> = នៅក្នុង · <strong>on</strong> = នៅលើ (ប៉ះ) · <strong>under</strong> = នៅក្រោម · <strong>next to</strong> = នៅក្បែរ · <strong>between</strong> = នៅចន្លោះ · <strong>in front of</strong> = នៅខាងមុខ · <strong>behind</strong> = នៅខាងក្រោយ។</p>
            <p>កុំភ្លេច <strong>is / are</strong>៖ <em>The cat is under the chair.</em></p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ The book is in the table. → ✅ The book is on the table.</p></li>
            <li><p>❌ next the school → ✅ next to the school</p></li>
            <li><p>❌ The cat under the chair. → ✅ The cat is under the chair.</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['My phone is in my bag.', 'ទូរស័ព្ទរបស់ខ្ញុំនៅក្នុងកាបូប។'],
        ['The cup is on the table.', 'ពែងនៅលើតុ។'],
        ['The dog is sleeping under the tree.', 'ឆ្កែកំពុងដេកនៅក្រោមដើមឈើ។'],
        ['The pharmacy is next to the bank.', 'ឱសថស្ថាននៅក្បែរធនាគារ។'],
        ['My house is between the school and the pagoda.', 'ផ្ទះខ្ញុំនៅចន្លោះសាលារៀន និងវត្ត។'],
        ['There is a motorbike in front of the shop.', 'មានម៉ូតូមួយនៅខាងមុខហាង។'],
        ['The kitchen is behind the living room.', 'ផ្ទះបាយនៅខាងក្រោយបន្ទប់ទទួលភ្ញៀវ។'],
        ['Where are my keys? — They are on the bed.', 'តើកូនសោរបស់ខ្ញុំនៅឯណា? — វានៅលើគ្រែ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: In, on, under, next to',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'The milk is ___ the fridge.',
                'options' => ['in' => true, 'on' => false, 'between' => false],
                'explanation' => 'Inside something: in.',
                'explanation_km' => 'នៅខាងក្នុង៖ in។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The picture is ___ the wall.',
                'options' => ['on' => true, 'in' => false, 'under' => false],
                'explanation' => 'Touching a surface: on the wall.',
                'explanation_km' => 'ប៉ះលើផ្ទៃ៖ on the wall។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The school is ___ the hospital.',
                'options' => ['next to' => true, 'next' => false, 'on' => false],
                'explanation' => 'At the side of: next to.',
                'explanation_km' => 'នៅក្បែរ៖ next to។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"I live in Battambang." is a correct sentence.',
                'correct' => true,
                'explanation' => 'Cities: in.',
                'explanation_km' => 'ទីក្រុង៖ in។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"The shoes under the bed." is a correct sentence.',
                'correct' => false,
                'explanation' => 'The sentence needs are: The shoes are under the bed.',
                'explanation_km' => 'ប្រយោគត្រូវការ are៖ The shoes are under the bed។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'B is ___ A and C. (in the middle)',
                'answers' => ['between'],
                'explanation' => 'In the middle of two things: between.',
                'explanation_km' => 'នៅចន្លោះរបស់ពីរ៖ between។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['The car is in front of the house.'],
                'explanation' => 'Thing + is + preposition + place.',
                'explanation_km' => 'វត្ថុ + is + ធ្នាក់ + ទីកន្លែង។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'My bag is in the chair.',
                'options' => ['My bag' => false, 'is' => false, 'in' => true, 'the chair.' => false],
                'explanation' => 'On top of a chair: on the chair.',
                'explanation_km' => 'នៅលើកៅអី៖ on the chair។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The garden is ___ the house. (at the back)',
                'options' => ['behind' => true, 'in front of' => false, 'on' => false],
                'explanation' => 'At the back of: behind.',
                'explanation_km' => 'នៅខាងក្រោយ៖ behind។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"The bus stop is in front of the school." is a correct sentence.',
                'correct' => true,
                'explanation' => 'In front of = before the front side.',
                'explanation_km' => 'In front of = នៅខាងមុខ។',
            ],
        ],
    ],
];
