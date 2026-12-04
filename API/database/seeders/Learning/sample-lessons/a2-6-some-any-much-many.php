<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'some-any-much-many',
        'title_en' => 'Some, any, much, many',
        'title_km' => 'Some, any, much, many (ខ្លះ / ច្រើន)',
        'summary' => 'Use nouns you can count and nouns you cannot count: many eggs, much rice, some water.',
        'sort_order' => 6,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p><strong>Countable nouns</strong> can be counted: <em>one egg, two eggs</em>. They have a plural.</p>
            <p><strong>Uncountable nouns</strong> cannot be counted: <em>rice, water, money, sugar, information</em>. They have no plural — never <em>rices</em> or <em>moneys</em>.</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p></p></th><th><p>Countable</p></th><th><p>Uncountable</p></th></tr>
            <tr><td><p>Positive</p></td><td><p>some eggs</p></td><td><p>some rice</p></td></tr>
            <tr><td><p>Negative</p></td><td><p>not any eggs</p></td><td><p>not any rice</p></td></tr>
            <tr><td><p>Question</p></td><td><p>any eggs?</p></td><td><p>any rice?</p></td></tr>
            <tr><td><p>A big amount</p></td><td><p>many eggs</p></td><td><p>much rice</p></td></tr>
            <tr><td><p>Ask how much</p></td><td><p>How many eggs?</p></td><td><p>How much rice?</p></td></tr>
            </tbody></table>
            <p><strong>A lot of</strong> works with both: <em>a lot of eggs, a lot of rice</em>.</p>
            <p><strong>Offers:</strong> use some in questions when you offer something: <em>Would you like some tea?</em></p>
            <h2>When to use</h2>
            <ol>
            <li><p><strong>some</strong> — positive sentences and offers: <em>I bought some bread. Would you like some water?</em></p></li>
            <li><p><strong>any</strong> — negatives and questions: <em>Do you have any brothers? I don't have any money.</em></p></li>
            <li><p><strong>many</strong> — with countable nouns: <em>How many eggs do we need?</em></p></li>
            <li><p><strong>much</strong> — with uncountable nouns, mostly in negatives and questions: <em>I don't have much time.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ I don't have some money. → ✅ I don't have any money.</p></li>
            <li><p>❌ How much students are there? → ✅ How many students are there?</p></li>
            <li><p>❌ I need some informations. → ✅ I need some information.</p></li>
            <li><p>❌ There are many waters. → ✅ There is a lot of water.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>នាមរាប់បាន</strong>៖ egg, book, student — ប្រើ <strong>many</strong>។</p>
            <p><strong>នាមរាប់មិនបាន</strong>៖ rice, water, money, information — ប្រើ <strong>much</strong> ហើយគ្មាន -s ទេ។</p>
            <p><strong>some</strong> ក្នុងប្រយោគវិជ្ជមាន · <strong>any</strong> ក្នុងប្រយោគអវិជ្ជមាន និងសំណួរ។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I don't have some money. → ✅ I don't have any money.</p></li>
            <li><p>❌ How much students? → ✅ How many students?</p></li>
            <li><p>❌ informations → ✅ information</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I want some rice, please.', 'ខ្ញុំចង់បានបាយខ្លះ។'],
        ["We don't have any eggs.", 'យើងគ្មានស៊ុតទេ។'],
        ['Is there any sugar in the kitchen?', 'តើមានស្ករនៅក្នុងផ្ទះបាយទេ?'],
        ['How many brothers do you have?', 'តើអ្នកមានបងប្អូនប្រុសប៉ុន្មាននាក់?'],
        ['How much is this shirt?', 'តើអាវនេះថ្លៃប៉ុន្មាន?'],
        ["I don't drink much coffee.", 'ខ្ញុំមិនផឹកកាហ្វេច្រើនទេ។'],
        ['There are a lot of people at the market.', 'មានមនុស្សច្រើននៅផ្សារ។'],
        ['Would you like some tea?', 'តើអ្នកចង់ពិសាតែទេ?'],
    ],

    'quiz' => [
        'title' => 'Quiz: Some, any, much, many',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'There are ___ apples in the bag.',
                'options' => ['some' => true, 'any' => false, 'much' => false],
                'explanation' => 'Positive sentence: some.',
                'explanation_km' => 'ប្រយោគវិជ្ជមាន៖ some។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => "I don't have ___ time today.",
                'options' => ['much' => true, 'many' => false, 'some' => false],
                'explanation' => 'Time is uncountable, negative: much.',
                'explanation_km' => 'Time ជានាមរាប់មិនបាន អវិជ្ជមាន៖ much។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'How ___ students are in your class?',
                'options' => ['many' => true, 'much' => false, 'any' => false],
                'explanation' => 'Students can be counted: How many.',
                'explanation_km' => 'Students រាប់បាន៖ How many។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Are there ___ bananas?',
                'options' => ['any' => true, 'much' => false, 'a' => false],
                'explanation' => 'Questions: any.',
                'explanation_km' => 'សំណួរ៖ any។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Can you give me some informations?" is a correct sentence.',
                'correct' => false,
                'explanation' => 'Information is uncountable: some information.',
                'explanation_km' => 'Information ជានាមរាប់មិនបាន៖ some information។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"There is a lot of water in the river." is a correct sentence.',
                'correct' => true,
                'explanation' => 'A lot of works with uncountable nouns.',
                'explanation_km' => 'A lot of ប្រើបានជាមួយនាមរាប់មិនបាន។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'How ___ money do you need?',
                'answers' => ['much'],
                'explanation' => 'Money is uncountable: How much.',
                'explanation_km' => 'Money រាប់មិនបាន៖ How much។',
            ],
            [
                'type' => 'find_error',
                'prompt' => "We didn't buy some vegetables.",
                'options' => ['We' => false, "didn't buy" => false, 'some' => true, 'vegetables.' => false],
                'explanation' => 'Negative sentence: any.',
                'explanation_km' => 'ប្រយោគអវិជ្ជមាន៖ any។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['How many eggs do you need?'],
                'explanation' => 'How many + plural noun + do you + verb?',
                'explanation_km' => 'How many + នាមពហុវចនៈ + do you + កិរិយាសព្ទ?',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'There are ___ cars on the road today.',
                'options' => ['a lot of' => true, 'much' => false, 'any' => false],
                'explanation' => 'Positive sentence, countable: a lot of (or many).',
                'explanation_km' => 'ប្រយោគវិជ្ជមាន នាមរាប់បាន៖ a lot of (ឬ many)។',
            ],
        ],
    ],
];
