<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-beginners',

    'lesson' => [
        'slug' => 'this-that-these-those',
        'title_en' => 'This, that, these, those',
        'title_km' => 'This, that, these, those (នេះ / នោះ)',
        'summary' => 'Point to things near you and far from you: this book, those houses.',
        'sort_order' => 8,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use <strong>this, that, these</strong> and <strong>those</strong> to show which thing we mean.</p>
            <p><strong>This</strong> and <strong>these</strong> are for things near you (here). <strong>That</strong> and <strong>those</strong> are for things far from you (there).</p>
            <p>In Khmer we say <em>សៀវភៅនេះ</em> for one book or many books. In English the word changes: <em>this book</em> (one), <em>these books</em> (many).</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p></p></th><th><p>One thing</p></th><th><p>Many things</p></th></tr>
            <tr><td><p>Near (here)</p></td><td><p>this pen</p></td><td><p>these pens</p></td></tr>
            <tr><td><p>Far (there)</p></td><td><p>that pen</p></td><td><p>those pens</p></td></tr>
            </tbody></table>
            <p><strong>With to be:</strong> This is my bag. · These are my bags. · That is (that's) her house. · Those are her houses.</p>
            <h2>When to use</h2>
            <ol>
            <li><p>To point to a thing — <em>This phone is new.</em></p></li>
            <li><p>To introduce people — <em>This is my friend, Dara.</em></p></li>
            <li><p>To ask about things — <em>What is that? What are those?</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ This books are new. → ✅ These books are new. — many things: these.</p></li>
            <li><p>❌ Those is my shoes. → ✅ Those are my shoes. — those + are.</p></li>
            <li><p>❌ That are my car. → ✅ That is my car. — that + is.</p></li>
            <li><p>❌ These is my sister. → ✅ This is my sister. — one person: this.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>This</strong> (មួយ) និង <strong>these</strong> (ច្រើន) សម្រាប់អ្វីដែលនៅជិត។ <strong>That</strong> (មួយ) និង <strong>those</strong> (ច្រើន) សម្រាប់អ្វីដែលនៅឆ្ងាយ។</p>
            <p>ក្នុងភាសាខ្មែរ យើងនិយាយ «នេះ» ទាំងមួយ ទាំងច្រើន។ ក្នុងភាសាអង់គ្លេស ពាក្យប្តូរ៖ <em>this book</em> (មួយ), <em>these books</em> (ច្រើន)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ This books are new. → ✅ These books are new. — របស់ច្រើន ប្រើ these។</p></li>
            <li><p>❌ Those is my shoes. → ✅ Those are my shoes. — those + are។</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['This is my phone.', 'នេះគឺជាទូរស័ព្ទរបស់ខ្ញុំ។'],
        ['These are my friends.', 'ទាំងនេះគឺជាមិត្តភក្តិរបស់ខ្ញុំ។'],
        ['That house is very big.', 'ផ្ទះនោះធំណាស់។'],
        ['Those mangoes are sweet.', 'ផ្លែស្វាយទាំងនោះផ្អែម។'],
        ['What is this?', 'តើនេះជាអ្វី?'],
        ['Are those your shoes?', 'តើស្បែកជើងទាំងនោះជារបស់អ្នកទេ?'],
        ['This is my teacher, Mr. Sok.', 'នេះគឺជាគ្រូរបស់ខ្ញុំ លោកសុខ។'],
        ['I like that red bag.', 'ខ្ញុំចូលចិត្តកាបូបពណ៌ក្រហមនោះ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: This, that, these, those',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => '___ book here is mine.',
                'options' => ['This' => true, 'These' => false, 'Those' => false],
                'explanation' => 'One thing, near (here): this.',
                'explanation_km' => 'របស់មួយ នៅជិត៖ this។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Look at ___ birds in the sky!',
                'options' => ['those' => true, 'this' => false, 'that' => false],
                'explanation' => 'Many things, far away: those.',
                'explanation_km' => 'របស់ច្រើន នៅឆ្ងាយ៖ those។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'These ___ my pencils.',
                'options' => ['are' => true, 'is' => false, 'am' => false],
                'explanation' => 'These (many) + are.',
                'explanation_km' => 'These (ច្រើន) + are។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"That are my bike." is a correct sentence.',
                'correct' => false,
                'explanation' => 'That (one) + is: That is my bike.',
                'explanation_km' => 'That (មួយ) + is៖ That is my bike។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"This is my brother, Vibol." is a correct sentence.',
                'correct' => true,
                'explanation' => 'We use this to introduce one person.',
                'explanation_km' => 'យើងប្រើ this ដើម្បីណែនាំមនុស្សម្នាក់។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => '___ shoes here are new. (near, many)',
                'answers' => ['These'],
                'explanation' => 'Near and many: these.',
                'explanation_km' => 'នៅជិត និងច្រើន៖ these។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['Those houses are very old.'],
                'explanation' => 'Those + noun + are + adjective.',
                'explanation_km' => 'Those + នាម + are + គុណនាម។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'This oranges are very sweet.',
                'options' => ['This' => true, 'oranges' => false, 'are' => false, 'very sweet.' => false],
                'explanation' => 'Oranges is plural, so: These oranges.',
                'explanation_km' => 'Oranges ជាពហុវចនៈ ដូច្នេះ៖ These oranges។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Is ___ your pen over there?',
                'options' => ['that' => true, 'these' => false, 'this' => false],
                'explanation' => 'One thing, far away (over there): that.',
                'explanation_km' => 'របស់មួយ នៅឆ្ងាយ (over there)៖ that។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'What are ___ over there? (far, many)',
                'answers' => ['those'],
                'explanation' => 'Far and many: those.',
                'explanation_km' => 'នៅឆ្ងាយ និងច្រើន៖ those។',
            ],
        ],
    ],
];
