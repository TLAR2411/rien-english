<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'always-usually-sometimes-never',
        'title_en' => 'Always, usually, sometimes, never',
        'title_km' => 'Always, usually, sometimes, never (ញឹកញាប់ប៉ុណ្ណា)',
        'summary' => 'Say how often you do things and put the word in the right place: I always eat breakfast.',
        'sort_order' => 11,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p><strong>Adverbs of frequency</strong> tell us how often something happens.</p>
            <table><tbody>
            <tr><th><p>Word</p></th><th><p>How often</p></th></tr>
            <tr><td><p>always</p></td><td><p>100% — every time</p></td></tr>
            <tr><td><p>usually</p></td><td><p>about 80%</p></td></tr>
            <tr><td><p>often</p></td><td><p>about 60%</p></td></tr>
            <tr><td><p>sometimes</p></td><td><p>about 40%</p></td></tr>
            <tr><td><p>rarely</p></td><td><p>about 10%</p></td></tr>
            <tr><td><p>never</p></td><td><p>0% — not one time</p></td></tr>
            </tbody></table>
            <h2>Form</h2>
            <p>Where to put the word:</p>
            <ol>
            <li><p><strong>Before the main verb:</strong> I <strong>always</strong> get up early. She <strong>never</strong> drinks coffee.</p></li>
            <li><p><strong>After am / is / are:</strong> He is <strong>usually</strong> happy. They are <strong>often</strong> late.</p></li>
            <li><p><strong>Questions:</strong> Do you <strong>often</strong> go to the cinema? How often do you exercise?</p></li>
            </ol>
            <h2>When to use</h2>
            <ol>
            <li><p>To talk about habits — <em>I usually walk to school.</em></p></li>
            <li><p>To answer "How often …?" — <em>How often do you cook? — I sometimes cook.</em></p></li>
            <li><p>To describe people — <em>He is always kind.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ I go always to school by bike. → ✅ I always go to school by bike. — before the main verb.</p></li>
            <li><p>❌ She always is late. → ✅ She is always late. — after is.</p></li>
            <li><p>❌ I don't never eat meat. → ✅ I never eat meat. — never is already negative.</p></li>
            <li><p>❌ He usually play football. → ✅ He usually plays football. — still add -s.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>always = ជានិច្ច · usually = ជាធម្មតា · often = ញឹកញាប់ · sometimes = ពេលខ្លះ · rarely = កម្រ · never = មិនដែល។</p>
            <p>ដាក់ពាក្យនេះ <strong>មុខកិរិយាសព្ទសំខាន់</strong> (I always eat) ប៉ុន្តែ <strong>ក្រោយ am / is / are</strong> (She is always late)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I go always to school. → ✅ I always go to school.</p></li>
            <li><p>❌ I don't never eat meat. → ✅ I never eat meat. — never មានន័យអវិជ្ជមានរួចហើយ។</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I always eat breakfast at home.', 'ខ្ញុំតែងតែញ៉ាំអាហារពេលព្រឹកនៅផ្ទះ។'],
        ['My father usually goes to work at seven.', 'ឪពុកខ្ញុំជាធម្មតាទៅធ្វើការនៅម៉ោងប្រាំពីរ។'],
        ['We often visit our grandparents on Sunday.', 'យើងតែងទៅលេងជីដូនជីតានៅថ្ងៃអាទិត្យ។'],
        ['She sometimes cooks fish soup.', 'ពេលខ្លះនាងស្ងោរសម្លត្រី។'],
        ['He never drinks alcohol.', 'គាត់មិនដែលផឹកស្រាទេ។'],
        ['The bus is usually on time.', 'ឡានក្រុងជាធម្មតាមកទាន់ពេល។'],
        ['Do you often play sports?', 'តើអ្នកលេងកីឡាញឹកញាប់ទេ?'],
        ['How often do you study English?', 'តើអ្នករៀនភាសាអង់គ្លេសញឹកញាប់ប៉ុណ្ណា?'],
    ],

    'quiz' => [
        'title' => 'Quiz: Always, usually, sometimes, never',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'Choose the correct sentence.',
                'options' => ['I always drink water in the morning.' => true, 'I drink always water in the morning.' => false, 'Always I drink water in the morning always.' => false],
                'explanation' => 'Put always before the main verb.',
                'explanation_km' => 'ដាក់ always មុខកិរិយាសព្ទសំខាន់។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Choose the correct sentence.',
                'options' => ['She is never late.' => true, 'She never is late.' => false, 'She is late never.' => false],
                'explanation' => 'Put never after is.',
                'explanation_km' => 'ដាក់ never ក្រោយ is។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'I go to the beach once a year. I ___ go to the beach.',
                'options' => ['rarely' => true, 'always' => false, 'usually' => false],
                'explanation' => 'Once a year is not often: rarely.',
                'explanation_km' => 'ម្តងក្នុងមួយឆ្នាំ មិនញឹកញាប់ទេ៖ rarely។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"I don\'t never eat durian." is a correct sentence.',
                'correct' => false,
                'explanation' => 'Never is already negative: I never eat durian.',
                'explanation_km' => 'Never មានន័យអវិជ្ជមានរួចហើយ៖ I never eat durian។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"My brother usually plays games after school." is a correct sentence.',
                'correct' => true,
                'explanation' => 'Usually goes before the verb, and plays has -s.',
                'explanation_km' => 'Usually នៅមុខកិរិយាសព្ទ ហើយ plays មាន -s។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => '___ often do you go to the market?',
                'answers' => ['How'],
                'explanation' => 'To ask about frequency: How often …?',
                'explanation_km' => 'ដើម្បីសួរពីភាពញឹកញាប់៖ How often …?',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['We sometimes eat at a restaurant.'],
                'explanation' => 'Who + sometimes + verb + rest.',
                'explanation_km' => 'នរណា + sometimes + កិរិយាសព្ទ + ផ្នែកផ្សេង។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'They are late usually for class.',
                'options' => ['They are' => false, 'late usually' => true, 'for' => false, 'class.' => false],
                'explanation' => 'Put usually right after are: They are usually late.',
                'explanation_km' => 'ដាក់ usually ភ្លាមក្រោយ are៖ They are usually late។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'I go to the gym on Monday, Wednesday and Friday. I ___ go to the gym.',
                'options' => ['often' => true, 'never' => false, 'rarely' => false],
                'explanation' => 'Three times a week: often.',
                'explanation_km' => 'បីដងក្នុងមួយសប្តាហ៍៖ often។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'She is ___ happy. (100%)',
                'answers' => ['always'],
                'explanation' => '100% = always; after is.',
                'explanation_km' => '100% = always; នៅក្រោយ is។',
            ],
        ],
    ],
];
