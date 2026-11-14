<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'going-to-future',
        'title_en' => 'Future: going to',
        'title_km' => 'អនាគតកាល៖ going to (នឹង / គ្រោងនឹង)',
        'summary' => 'Talk about plans and things you can see will happen: I am going to visit my aunt.',
        'sort_order' => 9,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use <strong>be going to + verb</strong> for:</p>
            <ol>
            <li><p><strong>Plans</strong> — things you decided before now: <em>I am going to study medicine.</em></p></li>
            <li><p><strong>Things we can see will happen</strong> — <em>Look at the black clouds! It is going to rain.</em></p></li>
            </ol>
            <p>In Khmer we say <em>ខ្ញុំនឹងទៅ</em> or <em>ខ្ញុំគ្រោងនឹងទៅ</em>. In English: <em>I am going to go.</em></p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p></p></th><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>I</p></td><td><p>I'm going to cook.</p></td><td><p>I'm not going to cook.</p></td><td><p>Am I going to cook?</p></td></tr>
            <tr><td><p>he / she / it</p></td><td><p>She's going to cook.</p></td><td><p>She isn't going to cook.</p></td><td><p>Is she going to cook?</p></td></tr>
            <tr><td><p>you / we / they</p></td><td><p>They're going to cook.</p></td><td><p>They aren't going to cook.</p></td><td><p>Are they going to cook?</p></td></tr>
            </tbody></table>
            <p><strong>Time words:</strong> tomorrow, tonight, next week, next year, this weekend, soon</p>
            <h2>When to use</h2>
            <ol>
            <li><p>Plans you made before — <em>I'm going to visit Kampot next month.</em></p></li>
            <li><p>Things you can see will happen — <em>Look at those clouds. It's going to rain.</em></p></li>
            <li><p>Asking about plans — <em>What are you going to do after school?</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ I going to visit Kep. → ✅ I am going to visit Kep. — do not forget am.</p></li>
            <li><p>❌ She is going to buys a car. → ✅ She is going to buy a car. — base verb after to.</p></li>
            <li><p>❌ We are going visit you. → ✅ We are going to visit you. — do not forget to.</p></li>
            <li><p>❌ Do you going to come? → ✅ Are you going to come?</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>am / is / are + going to + កិរិយាសព្ទដើម</strong> សម្រាប់ផែនការដែលបានសម្រេចរួច ឬអ្វីដែលយើងឃើញថានឹងកើតឡើង។</p>
            <p>ឧទាហរណ៍៖ <em>It is going to rain.</em> = មេឃនឹងភ្លៀងហើយ (យើងឃើញពពកខ្មៅ)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I going to visit Kep. → ✅ I am going to visit Kep.</p></li>
            <li><p>❌ going visit → ✅ going to visit</p></li>
            <li><p>❌ going to buys → ✅ going to buy</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I am going to visit my grandparents this weekend.', 'ខ្ញុំនឹងទៅលេងជីដូនជីតានៅចុងសប្តាហ៍នេះ។'],
        ['She is going to study in Australia next year.', 'នាងនឹងទៅរៀននៅអូស្ត្រាលីនៅឆ្នាំក្រោយ។'],
        ['Look at the sky. It is going to rain.', 'មើលមេឃមើល៍។ មេឃនឹងភ្លៀងហើយ។'],
        ["We aren't going to go out tonight.", 'យើងនឹងមិនចេញទៅក្រៅយប់នេះទេ។'],
        ['Are you going to watch the football match?', 'តើអ្នកនឹងមើលការប្រកួតបាល់ទាត់ទេ?'],
        ['What are you going to do after school?', 'តើអ្នកនឹងធ្វើអ្វីបន្ទាប់ពីរៀនចប់?'],
        ['My parents are going to open a small shop.', 'ឪពុកម្តាយខ្ញុំនឹងបើកហាងតូចមួយ។'],
        ['Be careful! You are going to fall.', 'ប្រយ័ត្ន! អ្នកនឹងដួលហើយ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Going to',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'I ___ going to clean my room tomorrow.',
                'options' => ['am' => true, 'is' => false, 'do' => false],
                'explanation' => 'I + am + going to.',
                'explanation_km' => 'I + am + going to។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'They are going to ___ a new house.',
                'options' => ['build' => true, 'builds' => false, 'building' => false],
                'explanation' => 'After going to, use the base verb.',
                'explanation_km' => 'បន្ទាប់ពី going to ប្រើកិរិយាសព្ទដើម។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => '___ your sister going to get married?',
                'options' => ['Is' => true, 'Does' => false, 'Are' => false],
                'explanation' => 'Your sister = she → Is she going to …?',
                'explanation_km' => 'Your sister = she → Is she going to …?',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"We going to have a party." is a correct sentence.',
                'correct' => false,
                'explanation' => 'Add are: We are going to have a party.',
                'explanation_km' => 'បន្ថែម are៖ We are going to have a party។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"He isn\'t going to work on Sunday." is a correct sentence.',
                'correct' => true,
                'explanation' => "Negative: isn't going to + base verb.",
                'explanation_km' => "អវិជ្ជមាន៖ isn't going to + កិរិយាសព្ទដើម។",
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Look at that man! He ___ (fall) into the water.',
                'answers' => ['is going to fall', "'s going to fall"],
                'explanation' => 'We can see it will happen: is going to.',
                'explanation_km' => 'យើងឃើញថាវានឹងកើតឡើង៖ is going to។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['What are you going to eat tonight?'],
                'explanation' => 'Question word + are + you + going to + verb.',
                'explanation_km' => 'ពាក្យសំណួរ + are + you + going to + កិរិយាសព្ទ។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'My friends are going visit Laos.',
                'options' => ['My friends' => false, 'are' => false, 'going visit' => true, 'Laos.' => false],
                'explanation' => 'We need to: going to visit.',
                'explanation_km' => 'ត្រូវការ to៖ going to visit។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'What ___ you going to do this weekend?',
                'options' => ['are' => true, 'do' => false, 'will' => false],
                'explanation' => 'Question: What + are + you + going to …?',
                'explanation_km' => 'សំណួរ៖ What + are + you + going to …?',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'We ___ (not / go) to the party tonight.',
                'answers' => ['aren\'t going to go', 'are not going to go'],
                'explanation' => 'Negative: aren\'t going to + base verb.',
                'explanation_km' => 'អវិជ្ជមាន៖ aren\'t going to + កិរិយាសព្ទដើម។',
            ],
        ],
    ],
];
