<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-beginners',

    'lesson' => [
        'slug' => 'can-cant',
        'title_en' => "Can and can't",
        'title_km' => "Can និង can't (អាច / មិនអាច)",
        'summary' => 'Talk about what you are able to do and ask for permission: I can swim. Can I sit here?',
        'sort_order' => 12,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use <strong>can</strong> to talk about ability (things we are able to do) and to ask for or give permission.</p>
            <p><strong>Can</strong> is the same for every person — never <em>cans</em>. After can, use the base verb with no -s and no <em>to</em>.</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>I can swim.</p></td><td><p>I can't (cannot) swim.</p></td><td><p>Can you swim?</p></td></tr>
            <tr><td><p>She can drive.</p></td><td><p>She can't drive.</p></td><td><p>Can she drive?</p></td></tr>
            </tbody></table>
            <p><strong>Short answers:</strong> Yes, I can. / No, I can't.</p>
            <h2>When to use</h2>
            <ol>
            <li><p>Ability — <em>My brother can speak three languages.</em></p></li>
            <li><p>Asking for permission — <em>Can I use your pen?</em></p></li>
            <li><p>Asking for help — <em>Can you help me, please?</em></p></li>
            <li><p>Saying something is possible — <em>You can buy tickets online.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ She cans cook. → ✅ She can cook. — no -s on can.</p></li>
            <li><p>❌ He can to play guitar. → ✅ He can play guitar. — no to after can.</p></li>
            <li><p>❌ I can speaks English. → ✅ I can speak English. — base verb after can.</p></li>
            <li><p>❌ Do you can swim? → ✅ Can you swim? — no do with can.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>can</strong> = អាច · <strong>can't</strong> = មិនអាច។ យើងប្រើវាដើម្បីនិយាយពីសមត្ថភាព និងដើម្បីសុំការអនុញ្ញាត។</p>
            <p><strong>can</strong> ដូចគ្នាសម្រាប់គ្រប់មនុស្ស។ បន្ទាប់ពី can ប្រើកិរិយាសព្ទដើម (គ្មាន -s គ្មាន to)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ She cans cook. → ✅ She can cook.</p></li>
            <li><p>❌ He can to play guitar. → ✅ He can play guitar.</p></li>
            <li><p>❌ Do you can swim? → ✅ Can you swim?</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I can ride a motorbike.', 'ខ្ញុំអាចជិះម៉ូតូបាន។'],
        ["My grandmother can't read English.", 'យាយរបស់ខ្ញុំមិនអាចអានភាសាអង់គ្លេសបានទេ។'],
        ['Can you speak Khmer?', 'តើអ្នកអាចនិយាយភាសាខ្មែរបានទេ?'],
        ['Yes, I can.', 'បាទ/ចាស ខ្ញុំអាច។'],
        ['Can I open the window?', 'តើខ្ញុំអាចបើកបង្អួចបានទេ?'],
        ['Can you help me, please?', 'តើអ្នកអាចជួយខ្ញុំបានទេ?'],
        ['She can cook very well.', 'នាងអាចធ្វើម្ហូបបានឆ្ងាញ់ណាស់។'],
        ["We can't go out because it is raining.", 'យើងមិនអាចចេញទៅក្រៅបានទេ ព្រោះមេឃកំពុងភ្លៀង។'],
    ],

    'quiz' => [
        'title' => "Quiz: Can and can't",
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'My sister ___ play the piano.',
                'options' => ['can' => true, 'cans' => false, 'can to' => false],
                'explanation' => 'Can is the same for every person, with no to after it.',
                'explanation_km' => 'Can ដូចគ្នាសម្រាប់គ្រប់មនុស្ស ហើយគ្មាន to បន្ទាប់។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Can you ___ me?',
                'options' => ['help' => true, 'helps' => false, 'to help' => false],
                'explanation' => 'After can, use the base verb: help.',
                'explanation_km' => 'បន្ទាប់ពី can ប្រើកិរិយាសព្ទដើម៖ help។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => '___ I sit here?',
                'options' => ['Can' => true, 'Do' => false, 'Am' => false],
                'explanation' => 'To ask for permission: Can I …?',
                'explanation_km' => 'ដើម្បីសុំការអនុញ្ញាត៖ Can I …?',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Do you can swim?" is a correct sentence.',
                'correct' => false,
                'explanation' => 'Questions with can do not use do: Can you swim?',
                'explanation_km' => 'សំណួរជាមួយ can មិនប្រើ do ទេ៖ Can you swim?',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"He can\'t come to the party." is a correct sentence.',
                'correct' => true,
                'explanation' => "Can't + base verb: can't come.",
                'explanation_km' => "Can't + កិរិយាសព្ទដើម៖ can't come។",
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Can your brother drive? — Yes, he ___.',
                'answers' => ['can'],
                'explanation' => 'Short answer: Yes, he can.',
                'explanation_km' => 'ចម្លើយខ្លី៖ Yes, he can។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['Can you speak English?'],
                'explanation' => 'Can + person + verb …?',
                'explanation_km' => 'Can + មនុស្ស + កិរិយាសព្ទ …?',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'My father can speaks French.',
                'options' => ['My father' => false, 'can' => false, 'speaks' => true, 'French.' => false],
                'explanation' => 'After can, no -s: can speak.',
                'explanation_km' => 'បន្ទាប់ពី can គ្មាន -s ទេ៖ can speak។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'I\'m sorry, I ___ come to your party. I have to work.',
                'options' => ['can\'t' => true, 'don\'t can' => false, 'can' => false],
                'explanation' => 'Not able: can\'t.',
                'explanation_km' => 'មិនអាច៖ can\'t។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Can you swim? — No, I ___.',
                'answers' => ['can\'t', 'cannot'],
                'explanation' => 'Short answer: No, I can\'t.',
                'explanation_km' => 'ចម្លើយខ្លី៖ No, I can\'t។',
            ],
        ],
    ],
];
