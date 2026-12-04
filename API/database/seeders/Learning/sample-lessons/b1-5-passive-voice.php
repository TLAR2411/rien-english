<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-real-life',

    'lesson' => [
        'slug' => 'passive-voice',
        'title_en' => 'Passive voice: is made, was built',
        'title_km' => 'កម្មវាច្យ (Passive voice)៖ is made, was built',
        'summary' => 'Focus on the action, not the person who does it: Rice is grown in Battambang.',
        'sort_order' => 5,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>In an <strong>active</strong> sentence, the subject does the action: <em>Farmers grow rice.</em></p>
            <p>In a <strong>passive</strong> sentence, the subject receives the action: <em>Rice is grown (by farmers).</em></p>
            <p>We use the passive when the action is more important than the person, or when we don't know who did it.</p>
            <h2>Form</h2>
            <p><strong>be + past participle</strong></p>
            <table><tbody>
            <tr><th><p>Tense</p></th><th><p>Active</p></th><th><p>Passive</p></th></tr>
            <tr><td><p>Present Simple</p></td><td><p>They make silk here.</p></td><td><p>Silk is made here.</p></td></tr>
            <tr><td><p>Past Simple</p></td><td><p>The king built the temple.</p></td><td><p>The temple was built by the king.</p></td></tr>
            <tr><td><p>Plural</p></td><td><p>People speak Khmer.</p></td><td><p>Khmer is spoken. / Cars are made in Japan.</p></td></tr>
            </tbody></table>
            <p><strong>by</strong> + the person: use it only when it is important information. <em>The book was written by Krom Ngoy.</em></p>
            <h2>When to use</h2>
            <ol>
            <li><p>We don't know who — <em>My bike was stolen.</em></p></li>
            <li><p>It is not important who — <em>The road is cleaned every day.</em></p></li>
            <li><p>Facts, news and processes — <em>Angkor Wat was built in the 12th century.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ The temple built in 1150. → ✅ The temple was built in 1150. — do not forget be.</p></li>
            <li><p>❌ English is speak in many countries. → ✅ English is spoken … — past participle.</p></li>
            <li><p>❌ The cars is made in Korea. → ✅ The cars are made in Korea.</p></li>
            <li><p>❌ My phone was stole. → ✅ My phone was stolen.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>ប្រយោគ <strong>Passive</strong> ផ្តោតលើសកម្មភាព មិនមែនលើអ្នកធ្វើទេ។ រូបមន្ត៖ <strong>be (is / are / was / were) + កិរិយាសព្ទទម្រង់ទី៣</strong>។</p>
            <p>ក្នុងភាសាខ្មែរ យើងតែងប្រើ «ត្រូវបាន»៖ <em>ប្រាសាទត្រូវបានសាងសង់</em> = <em>The temple was built.</em></p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ The temple built in 1150. → ✅ The temple was built in 1150.</p></li>
            <li><p>❌ My phone was stole. → ✅ My phone was stolen.</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['Rice is grown in Battambang.', 'ស្រូវត្រូវបានដាំនៅបាត់ដំបង។'],
        ['Angkor Wat was built in the 12th century.', 'អង្គរវត្តត្រូវបានសាងសង់នៅសតវត្សរ៍ទី១២។'],
        ['My motorbike was stolen last night.', 'ម៉ូតូរបស់ខ្ញុំត្រូវបានគេលួចកាលពីយប់មិញ។'],
        ['Khmer silk is made by hand.', 'សូត្រខ្មែរត្រូវបានធ្វើដោយដៃ។'],
        ['English is spoken all over the world.', 'ភាសាអង់គ្លេសត្រូវបាននិយាយនៅទូទាំងពិភពលោក។'],
        ['The letters were sent yesterday.', 'សំបុត្រទាំងនោះត្រូវបានផ្ញើកាលពីម្សិលមិញ។'],
        ['The streets are cleaned every morning.', 'ផ្លូវត្រូវបានបោសសម្អាតរៀងរាល់ព្រឹក។'],
        ['Was the meeting cancelled?', 'តើកិច្ចប្រជុំត្រូវបានលុបចោលទេ?'],
    ],

    'quiz' => [
        'title' => 'Quiz: Passive voice',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'This bridge ___ in 2010.',
                'options' => ['was built' => true, 'built' => false, 'is build' => false],
                'explanation' => 'Past passive: was + past participle.',
                'explanation_km' => 'Passive អតីតកាល៖ was + ទម្រង់ទី៣។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Coffee ___ in Mondulkiri.',
                'options' => ['is grown' => true, 'grows by' => false, 'is grew' => false],
                'explanation' => 'Present passive: is + past participle (grow → grown).',
                'explanation_km' => 'Passive បច្ចុប្បន្ន៖ is + ទម្រង់ទី៣ (grow → grown)។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'These shoes ___ in Vietnam.',
                'options' => ['are made' => true, 'is made' => false, 'are make' => false],
                'explanation' => 'These shoes (plural) → are made.',
                'explanation_km' => 'These shoes (ពហុវចនៈ) → are made។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"My wallet was stole on the bus." is a correct sentence.',
                'correct' => false,
                'explanation' => 'The past participle of steal is stolen.',
                'explanation_km' => 'ទម្រង់ទី៣នៃ steal គឺ stolen។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"The exam results were announced today." is a correct sentence.',
                'correct' => true,
                'explanation' => 'Plural, past: were + past participle.',
                'explanation_km' => 'ពហុវចនៈ អតីតកាល៖ were + ទម្រង់ទី៣។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'This song ___ (write) by Sinn Sisamouth.',
                'answers' => ['was written'],
                'explanation' => 'Past passive: was + written.',
                'explanation_km' => 'Passive អតីតកាល៖ was + written។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['The windows are cleaned every week.'],
                'explanation' => 'Thing + are + past participle + time.',
                'explanation_km' => 'វត្ថុ + are + ទម្រង់ទី៣ + ពេលវេលា។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'The school opened by the minister in 2015.',
                'options' => ['The school' => false, 'opened' => true, 'by the minister' => false, 'in 2015.' => false],
                'explanation' => 'Passive needs be: The school was opened.',
                'explanation_km' => 'Passive ត្រូវការ be៖ The school was opened។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The meeting ___ because the boss was sick.',
                'options' => ['was cancelled' => true, 'cancelled' => false, 'is cancel' => false],
                'explanation' => 'Past passive: was + past participle.',
                'explanation_km' => 'Passive អតីតកាល៖ was + ទម្រង់ទី៣។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Khmer is spoken in Cambodia." is a correct sentence.',
                'correct' => true,
                'explanation' => 'Present passive: is + spoken.',
                'explanation_km' => 'Passive បច្ចុប្បន្ន៖ is + spoken។',
            ],
        ],
    ],
];
