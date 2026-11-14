<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'past-simple-irregular-verbs',
        'title_en' => 'Past Simple: irregular verbs',
        'title_km' => 'អតីតកាលសាមញ្ញ៖ កិរិយាសព្ទមិនទៀងទាត់',
        'summary' => 'Learn the common verbs that do not use -ed: go → went, eat → ate, buy → bought.',
        'sort_order' => 4,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>Many common verbs do not add -ed in the past. They have a special form. You need to learn them by heart.</p>
            <h2>Common irregular verbs</h2>
            <table><tbody>
            <tr><th><p>Verb</p></th><th><p>Past</p></th><th><p>Verb</p></th><th><p>Past</p></th></tr>
            <tr><td><p>go</p></td><td><p>went</p></td><td><p>buy</p></td><td><p>bought</p></td></tr>
            <tr><td><p>eat</p></td><td><p>ate</p></td><td><p>see</p></td><td><p>saw</p></td></tr>
            <tr><td><p>have</p></td><td><p>had</p></td><td><p>come</p></td><td><p>came</p></td></tr>
            <tr><td><p>do</p></td><td><p>did</p></td><td><p>get</p></td><td><p>got</p></td></tr>
            <tr><td><p>make</p></td><td><p>made</p></td><td><p>take</p></td><td><p>took</p></td></tr>
            <tr><td><p>say</p></td><td><p>said</p></td><td><p>give</p></td><td><p>gave</p></td></tr>
            <tr><td><p>write</p></td><td><p>wrote</p></td><td><p>drink</p></td><td><p>drank</p></td></tr>
            <tr><td><p>meet</p></td><td><p>met</p></td><td><p>sleep</p></td><td><p>slept</p></td></tr>
            </tbody></table>
            <h2>Form</h2>
            <p>Positive uses the special form: <em>I went to Kep.</em></p>
            <p>Negative and questions use <strong>did / didn't + base verb</strong>, the same as regular verbs: <em>I didn't go. Did you go?</em></p>
            <h2>When to use</h2>
            <ol>
            <li><p>Finished actions with a past time — <em>We ate lunch at noon.</em></p></li>
            <li><p>A list of past actions — <em>I got up, had a shower and went to work.</em></p></li>
            <li><p>Stories and news — <em>A big storm came last night.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ I goed to the market. → ✅ I went to the market.</p></li>
            <li><p>❌ Did you went to school? → ✅ Did you go to school?</p></li>
            <li><p>❌ She didn't ate breakfast. → ✅ She didn't eat breakfast.</p></li>
            <li><p>❌ We buyed a new phone. → ✅ We bought a new phone.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>កិរិយាសព្ទជាច្រើនមិនបន្ថែម -ed ទេ។ វាមានទម្រង់ពិសេសដែលត្រូវទន្ទេញ៖ go → went, eat → ate, buy → bought។</p>
            <p>ក្នុងប្រយោគអវិជ្ជមាន និងសំណួរ ប្រើ <strong>did / didn't + កិរិយាសព្ទដើម</strong> ដូចកិរិយាសព្ទទៀងទាត់ដែរ។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I goed to the market. → ✅ I went to the market.</p></li>
            <li><p>❌ Did you went? → ✅ Did you go?</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I went to Siem Reap last month.', 'ខ្ញុំបានទៅសៀមរាបកាលពីខែមុន។'],
        ['We ate fried noodles for lunch.', 'យើងបានញ៉ាំមីឆាសម្រាប់អាហារថ្ងៃត្រង់។'],
        ['She bought some fruit at the market.', 'នាងបានទិញផ្លែឈើខ្លះនៅផ្សារ។'],
        ['I saw my old teacher yesterday.', 'ខ្ញុំបានឃើញគ្រូចាស់របស់ខ្ញុំកាលពីម្សិលមិញ។'],
        ['He took a tuk-tuk to the airport.', 'គាត់បានជិះកង់បីទៅព្រលានយន្តហោះ។'],
        ["They didn't come to the meeting.", 'ពួកគេមិនបានមកប្រជុំទេ។'],
        ['Did you sleep well?', 'តើអ្នកគេងលក់ស្រួលទេ?'],
        ['My mother made num banh chok.', 'ម្តាយខ្ញុំបានធ្វើនំបញ្ចុក។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Past Simple (irregular verbs)',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'Yesterday I ___ to the bank.',
                'options' => ['went' => true, 'goed' => false, 'go' => false],
                'explanation' => 'go → went.',
                'explanation_km' => 'go → went។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'She ___ a letter to her friend.',
                'options' => ['wrote' => true, 'writed' => false, 'write' => false],
                'explanation' => 'write → wrote.',
                'explanation_km' => 'write → wrote។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Did you ___ the news?',
                'options' => ['see' => true, 'saw' => false, 'seen' => false],
                'explanation' => 'After did, use the base verb: see.',
                'explanation_km' => 'បន្ទាប់ពី did ប្រើកិរិយាសព្ទដើម៖ see។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"We bought a new fan last week." is a correct sentence.',
                'correct' => true,
                'explanation' => 'buy → bought.',
                'explanation_km' => 'buy → bought។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"He didn\'t had time." is a correct sentence.',
                'correct' => false,
                'explanation' => "After didn't, use the base verb: He didn't have time.",
                'explanation_km' => "បន្ទាប់ពី didn't ប្រើកិរិយាសព្ទដើម៖ He didn't have time។",
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'I ___ (meet) my friend at the café.',
                'answers' => ['met'],
                'explanation' => 'meet → met.',
                'explanation_km' => 'meet → met។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'They ___ (give) me a present.',
                'answers' => ['gave'],
                'explanation' => 'give → gave.',
                'explanation_km' => 'give → gave។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'Did your father went to work today?',
                'options' => ['Did' => false, 'your father' => false, 'went' => true, 'to work today?' => false],
                'explanation' => 'After did: go, not went.',
                'explanation_km' => 'បន្ទាប់ពី did៖ go មិនមែន went ទេ។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['What did you eat for breakfast?'],
                'explanation' => 'Question word + did + person + base verb?',
                'explanation_km' => 'ពាក្យសំណួរ + did + មនុស្ស + កិរិយាសព្ទដើម?',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'He ___ a lot of money last year.',
                'options' => ['made' => true, 'maked' => false, 'make' => false],
                'explanation' => 'make → made.',
                'explanation_km' => 'make → made។',
            ],
        ],
    ],
];
