<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'everyday-english',

    'lesson' => [
        'slug' => 'past-simple-regular-verbs',
        'title_en' => 'Past Simple: regular verbs',
        'title_km' => 'អតីតកាលសាមញ្ញ៖ កិរិយាសព្ទទៀងទាត់',
        'summary' => 'Talk about finished actions in the past: I watched a film. Did you call her?',
        'sort_order' => 3,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use the <strong>Past Simple</strong> for actions that started and finished in the past.</p>
            <p>For most verbs we add <strong>-ed</strong>: <em>work → worked, play → played</em>. The verb is the same for every person.</p>
            <p>In Khmer we say <em>ខ្ញុំបានមើលកុន</em>. In English we do not add a word like <em>បាន</em> — we change the verb: <em>I watched a film.</em></p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>She worked.</p></td><td><p>She didn't work.</p></td><td><p>Did she work?</p></td></tr>
            <tr><td><p>They played.</p></td><td><p>They didn't play.</p></td><td><p>Did they play?</p></td></tr>
            </tbody></table>
            <p><strong>After did / didn't, use the base verb:</strong> Did you watch? (not watched) · I didn't call. (not called)</p>
            <p><strong>Spelling:</strong> work → worked · live → lived (+d) · study → studied (y → ied) · play → played · stop → stopped (double)</p>
            <h2>When to use</h2>
            <ol>
            <li><p>With past time words — <em>yesterday, last week, in 2019, two hours ago</em></p></li>
            <li><p>Stories — <em>I opened the door and walked in.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ Yesterday I watch TV. → ✅ Yesterday I watched TV.</p></li>
            <li><p>❌ Did you called him? → ✅ Did you call him? — base verb after did.</p></li>
            <li><p>❌ She didn't cooked. → ✅ She didn't cook.</p></li>
            <li><p>❌ I studyed English. → ✅ I studied English.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>Past Simple</strong> សម្រាប់សកម្មភាពដែលបានចប់នៅក្នុងអតីតកាល។ កិរិយាសព្ទភាគច្រើនបន្ថែម <strong>-ed</strong>។</p>
            <p>ពាក្យ «បាន» ក្នុងភាសាខ្មែរ មិនត្រូវបកប្រែជាពាក្យមួយទេ — យើងប្តូរកិរិយាសព្ទ៖ <em>I watched</em>។</p>
            <p>បន្ទាប់ពី <strong>did / didn't</strong> ប្រើកិរិយាសព្ទដើម (គ្មាន -ed)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ Yesterday I watch TV. → ✅ Yesterday I watched TV.</p></li>
            <li><p>❌ Did you called him? → ✅ Did you call him?</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I watched a film last night.', 'ខ្ញុំបានមើលភាពយន្តកាលពីយប់មិញ។'],
        ['She cleaned the house on Saturday.', 'នាងបានសម្អាតផ្ទះនៅថ្ងៃសៅរ៍។'],
        ['We visited Kep two weeks ago.', 'យើងបានទៅលេងកែបកាលពីពីរសប្តាហ៍មុន។'],
        ['My brother studied in Japan.', 'បងប្រុសខ្ញុំបានរៀននៅប្រទេសជប៉ុន។'],
        ["He didn't answer my call.", 'គាត់មិនបានលើកទូរស័ព្ទរបស់ខ្ញុំទេ។'],
        ['Did you finish your homework?', 'តើអ្នកបានធ្វើកិច្ចការផ្ទះរួចហើយឬនៅ?'],
        ['The bus stopped in front of the school.', 'ឡានក្រុងបានឈប់នៅមុខសាលា។'],
        ['They lived in Kratie for ten years.', 'ពួកគេបានរស់នៅក្រចេះអស់រយៈពេលដប់ឆ្នាំ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Past Simple (regular verbs)',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'Last Sunday we ___ football.',
                'options' => ['played' => true, 'play' => false, 'plays' => false],
                'explanation' => 'Last Sunday = past: played.',
                'explanation_km' => 'Last Sunday = អតីតកាល៖ played។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Did she ___ the email?',
                'options' => ['send' => true, 'sent' => false, 'sended' => false],
                'explanation' => 'After did, use the base verb.',
                'explanation_km' => 'បន្ទាប់ពី did ប្រើកិរិយាសព្ទដើម។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'I ___ the door.',
                'options' => ["didn't open" => true, "didn't opened" => false, 'not opened' => false],
                'explanation' => "Negative: didn't + base verb.",
                'explanation_km' => "អវិជ្ជមាន៖ didn't + កិរិយាសព្ទដើម។",
            ],
            [
                'type' => 'true_false',
                'prompt' => '"He studyed hard for the exam." is a correct sentence.',
                'correct' => false,
                'explanation' => 'study → studied (y → ied).',
                'explanation_km' => 'study → studied (y → ied)។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"The train stopped at the station." is a correct sentence.',
                'correct' => true,
                'explanation' => 'stop → stopped (double the p).',
                'explanation_km' => 'stop → stopped (បន្ថែម p មួយទៀត)។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'My parents ___ (live) in Pursat before.',
                'answers' => ['lived'],
                'explanation' => 'Verbs ending in -e add -d: lived.',
                'explanation_km' => 'កិរិយាសព្ទបញ្ចប់ដោយ -e បន្ថែម -d៖ lived។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['Did you call your mother yesterday?'],
                'explanation' => 'Did + person + base verb + rest?',
                'explanation_km' => 'Did + មនុស្ស + កិរិយាសព្ទដើម + ផ្នែកផ្សេង?',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'Yesterday I cook rice for my family.',
                'options' => ['Yesterday' => false, 'I' => false, 'cook' => true, 'rice for my family.' => false],
                'explanation' => 'Yesterday = past: cooked.',
                'explanation_km' => 'Yesterday = អតីតកាល៖ cooked។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'They ___ for the bus for an hour.',
                'options' => ['waited' => true, 'waitted' => false, 'wait' => false],
                'explanation' => 'wait → waited (just add -ed).',
                'explanation_km' => 'wait → waited (បន្ថែម -ed ធម្មតា)។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'She ___ (not / like) the film.',
                'answers' => ['didn\'t like', 'did not like'],
                'explanation' => 'Negative: didn\'t + base verb.',
                'explanation_km' => 'អវិជ្ជមាន៖ didn\'t + កិរិយាសព្ទដើម។',
            ],
        ],
    ],
];
