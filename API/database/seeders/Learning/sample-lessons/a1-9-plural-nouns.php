<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-beginners',

    'lesson' => [
        'slug' => 'plural-nouns',
        'title_en' => 'Plural nouns: one book, two books',
        'title_km' => 'នាមពហុវចនៈ៖ one book, two books',
        'summary' => 'Add -s or -es to talk about more than one thing, and learn the special words like children and people.',
        'sort_order' => 9,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>A <strong>noun</strong> is a word for a person, an animal or a thing: <em>girl, dog, book</em>.</p>
            <p>When there is more than one, we usually add <strong>-s</strong>: <em>one book → two books</em>.</p>
            <p>In Khmer we say <em>សៀវភៅពីរ</em> and the word សៀវភៅ does not change. In English the noun changes: <em>two books</em>.</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>Rule</p></th><th><p>One</p></th><th><p>Many</p></th></tr>
            <tr><td><p>Most nouns: + s</p></td><td><p>cat, pen</p></td><td><p>cats, pens</p></td></tr>
            <tr><td><p>-s, -sh, -ch, -x: + es</p></td><td><p>bus, dish, watch, box</p></td><td><p>buses, dishes, watches, boxes</p></td></tr>
            <tr><td><p>consonant + y: y → ies</p></td><td><p>baby, city</p></td><td><p>babies, cities</p></td></tr>
            <tr><td><p>vowel + y: + s</p></td><td><p>boy, day</p></td><td><p>boys, days</p></td></tr>
            <tr><td><p>-f / -fe: → ves</p></td><td><p>leaf, knife</p></td><td><p>leaves, knives</p></td></tr>
            </tbody></table>
            <p><strong>Special words:</strong> man → men · woman → women · child → children · person → people · foot → feet · tooth → teeth · fish → fish</p>
            <h2>When to use</h2>
            <ol>
            <li><p>After numbers bigger than one — <em>three cats, ten students</em></p></li>
            <li><p>After many, some, a lot of — <em>many people, a lot of books</em></p></li>
            <li><p>After these / those — <em>these boxes</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ I have two brother. → ✅ I have two brothers. — add -s after a number.</p></li>
            <li><p>❌ There are many peoples. → ✅ There are many people. — people is already plural.</p></li>
            <li><p>❌ She has three childs. → ✅ She has three children.</p></li>
            <li><p>❌ The citys are big. → ✅ The cities are big. — y → ies.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>ពេលមានច្រើនជាងមួយ យើងបន្ថែម <strong>-s</strong> ឬ <strong>-es</strong> នៅចុងនាម៖ <em>one book → two books</em>។</p>
            <p>ក្នុងភាសាខ្មែរ នាមមិនប្តូរទេ (សៀវភៅពីរ)។ ក្នុងភាសាអង់គ្លេស ត្រូវប្តូរ។</p>
            <p>ពាក្យពិសេស៖ child → children, person → people, man → men, woman → women។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I have two brother. → ✅ I have two brothers. — បន្ថែម -s បន្ទាប់ពីលេខ។</p></li>
            <li><p>❌ many peoples → ✅ many people — people ជាពហុវចនៈរួចហើយ។</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I have two sisters.', 'ខ្ញុំមានបងប្អូនស្រីពីរនាក់។'],
        ['There are thirty students in my class.', 'មានសិស្សសាមសិបនាក់នៅក្នុងថ្នាក់ខ្ញុំ។'],
        ['She washes the dishes after dinner.', 'នាងលាងចានបន្ទាប់ពីអាហារពេលល្ងាច។'],
        ['The children are playing outside.', 'ក្មេងៗកំពុងលេងនៅខាងក្រៅ។'],
        ['Many people visit Angkor Wat.', 'មនុស្សជាច្រើនទៅទស្សនាអង្គរវត្ត។'],
        ['Phnom Penh and Siem Reap are big cities.', 'ភ្នំពេញ និងសៀមរាបគឺជាទីក្រុងធំៗ។'],
        ['Brush your teeth before bed.', 'ដុសធ្មេញមុនពេលចូលគេង។'],
        ['We buy three boxes of water.', 'យើងទិញទឹកបីកេស។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Plural nouns',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'I have three ___.',
                'options' => ['brothers' => true, 'brother' => false, 'brotheres' => false],
                'explanation' => 'After a number bigger than one, add -s.',
                'explanation_km' => 'បន្ទាប់ពីលេខធំជាងមួយ បន្ថែម -s។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'There are two ___ on the table.',
                'options' => ['boxes' => true, 'boxs' => false, 'box' => false],
                'explanation' => 'Nouns that end in -x add -es: boxes.',
                'explanation_km' => 'នាមដែលបញ្ចប់ដោយ -x បន្ថែម -es៖ boxes។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Many ___ live in Phnom Penh.',
                'options' => ['people' => true, 'peoples' => false, 'person' => false],
                'explanation' => 'The plural of person is people.',
                'explanation_km' => 'ពហុវចនៈនៃ person គឺ people។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"She has two babies." is a correct sentence.',
                'correct' => true,
                'explanation' => 'baby → babies (consonant + y → ies).',
                'explanation_km' => 'baby → babies (ព្យញ្ជនៈ + y → ies)។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"My aunt has four childs." is a correct sentence.',
                'correct' => false,
                'explanation' => 'The plural of child is children.',
                'explanation_km' => 'ពហុវចនៈនៃ child គឺ children។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'There are seven ___ (day) in a week.',
                'answers' => ['days'],
                'explanation' => 'Vowel + y: just add -s: days.',
                'explanation_km' => 'ស្រៈ + y៖ បន្ថែម -s ធម្មតា៖ days។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'My father has two ___ (watch).',
                'answers' => ['watches'],
                'explanation' => 'Nouns that end in -ch add -es.',
                'explanation_km' => 'នាមដែលបញ្ចប់ដោយ -ch បន្ថែម -es។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'There are five man in the room.',
                'options' => ['There are' => false, 'five' => false, 'man' => true, 'in the room.' => false],
                'explanation' => 'The plural of man is men.',
                'explanation_km' => 'ពហុវចនៈនៃ man គឺ men។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['There are many children in the park.'],
                'explanation' => 'There are + many + plural noun + place.',
                'explanation_km' => 'There are + many + នាមពហុវចនៈ + ទីកន្លែង។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The ___ are falling from the tree.',
                'options' => ['leaves' => true, 'leafs' => false, 'leaf' => false],
                'explanation' => 'leaf → leaves (f → ves).',
                'explanation_km' => 'leaf → leaves (f → ves)។',
            ],
        ],
    ],
];
