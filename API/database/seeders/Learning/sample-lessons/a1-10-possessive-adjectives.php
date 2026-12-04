<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-beginners',

    'lesson' => [
        'slug' => 'my-your-his-her',
        'title_en' => 'My, your, his, her, our, their',
        'title_km' => 'My, your, his, her (របស់ខ្ញុំ របស់អ្នក ...)',
        'summary' => 'Say who owns something: my bag, her name, their house.',
        'sort_order' => 10,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use <strong>my, your, his, her, its, our, their</strong> before a noun to say who it belongs to.</p>
            <p>In Khmer the owner comes after the thing: <em>កាបូបរបស់ខ្ញុំ</em>. In English the owner word comes <strong>before</strong> the thing: <em>my bag</em>.</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>Person</p></th><th><p>Owner word</p></th><th><p>Example</p></th></tr>
            <tr><td><p>I</p></td><td><p>my</p></td><td><p>my phone</p></td></tr>
            <tr><td><p>you</p></td><td><p>your</p></td><td><p>your name</p></td></tr>
            <tr><td><p>he</p></td><td><p>his</p></td><td><p>his car</p></td></tr>
            <tr><td><p>she</p></td><td><p>her</p></td><td><p>her book</p></td></tr>
            <tr><td><p>it</p></td><td><p>its</p></td><td><p>its tail</p></td></tr>
            <tr><td><p>we</p></td><td><p>our</p></td><td><p>our school</p></td></tr>
            <tr><td><p>they</p></td><td><p>their</p></td><td><p>their house</p></td></tr>
            </tbody></table>
            <p><strong>Name + 's:</strong> Dara's bike · my mother's job</p>
            <h2>When to use</h2>
            <ol>
            <li><p>To say who owns a thing — <em>This is my pen.</em></p></li>
            <li><p>To talk about family — <em>Her brother is a doctor.</em></p></li>
            <li><p>To ask about people — <em>What is your name?</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ Bag my is red. → ✅ My bag is red. — the owner word comes first.</p></li>
            <li><p>❌ She loves his mother. (her own mother) → ✅ She loves her mother. — for a woman, use her.</p></li>
            <li><p>❌ Its my book. → ✅ It's my book. — it's = it is; its = belongs to it.</p></li>
            <li><p>❌ They love they children. → ✅ They love their children.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>ពាក្យ <strong>my, your, his, her, its, our, their</strong> បង្ហាញថាវត្ថុនោះជារបស់នរណា។</p>
            <p>ក្នុងភាសាខ្មែរ ម្ចាស់នៅខាងក្រោយ (កាបូបរបស់ខ្ញុំ)។ ក្នុងភាសាអង់គ្លេស ម្ចាស់នៅខាងមុខ៖ <em>my bag</em>។</p>
            <p><strong>his</strong> = របស់គាត់ (ប្រុស) · <strong>her</strong> = របស់នាង (ស្រី)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ Bag my is red. → ✅ My bag is red.</p></li>
            <li><p>❌ She loves his mother. → ✅ She loves her mother. — សម្រាប់ស្រី ប្រើ her។</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['What is your name?', 'តើអ្នកឈ្មោះអ្វី?'],
        ['My name is Srey Mom.', 'ខ្ញុំឈ្មោះស្រីមុំ។'],
        ['His father is a farmer.', 'ឪពុករបស់គាត់ជាកសិករ។'],
        ['Her house is near the river.', 'ផ្ទះរបស់នាងនៅជិតទន្លេ។'],
        ['Our school has a big garden.', 'សាលារបស់យើងមានសួនច្បារធំមួយ។'],
        ['Their children study in Siem Reap.', 'កូនៗរបស់ពួកគេរៀននៅសៀមរាប។'],
        ['The dog is eating its food.', 'ឆ្កែកំពុងស៊ីអាហាររបស់វា។'],
        ["This is Dara's bike.", 'នេះគឺជាកង់របស់ដារ៉ា។'],
    ],

    'quiz' => [
        'title' => 'Quiz: My, your, his, her',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'I love ___ mother.',
                'options' => ['my' => true, 'me' => false, 'I' => false],
                'explanation' => 'I → my.',
                'explanation_km' => 'I → my។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Sophea is a nurse. ___ hospital is in Kampot.',
                'options' => ['Her' => true, 'His' => false, 'She' => false],
                'explanation' => 'Sophea is a woman: her.',
                'explanation_km' => 'សុភាជាស្ត្រី៖ her។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'We like ___ new teacher.',
                'options' => ['our' => true, 'us' => false, 'we' => false],
                'explanation' => 'We → our.',
                'explanation_km' => 'We → our។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'My parents sold ___ car.',
                'options' => ['their' => true, 'there' => false, 'they' => false],
                'explanation' => 'They → their. (there = a place)',
                'explanation_km' => 'They → their។ (there = ទីកន្លែង)',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Vuthy is washing his bike." is a correct sentence.',
                'correct' => true,
                'explanation' => 'Vuthy is a man: his.',
                'explanation_km' => 'វុទ្ធីជាបុរស៖ his។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'You and I are friends. This is ___ classroom.',
                'answers' => ['our'],
                'explanation' => 'You and I = we → our.',
                'explanation_km' => 'You and I = we → our។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['What is your phone number?'],
                'explanation' => 'Question word + is + your + thing.',
                'explanation_km' => 'ពាក្យសំណួរ + is + your + វត្ថុ។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'Mr. Chan drives her car to work.',
                'options' => ['Mr. Chan' => false, 'drives' => false, 'her car' => true, 'to work.' => false],
                'explanation' => 'Mr. Chan is a man and it is his own car: his car.',
                'explanation_km' => 'លោកចាន់ជាបុរស ហើយជាឡានរបស់គាត់៖ his car។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The cat is playing with ___ ball.',
                'options' => ['its' => true, 'it\'s' => false, 'his' => false],
                'explanation' => 'Belongs to it: its. (it\'s = it is)',
                'explanation_km' => 'ជារបស់វា៖ its។ (it\'s = it is)',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"They love they grandmother." is a correct sentence.',
                'correct' => false,
                'explanation' => 'They → their: They love their grandmother.',
                'explanation_km' => 'They → their៖ They love their grandmother។',
            ],
        ],
    ],
];
