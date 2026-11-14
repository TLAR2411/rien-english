<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-beginners',

    'lesson' => [
        'slug' => 'present-continuous',
        'title_en' => 'Present Continuous',
        'title_km' => 'បច្ចុប្បន្នកាលបន្ត (Present Continuous)',
        'summary' => 'Talk about what is happening now: I am reading. They are playing football.',
        'sort_order' => 14,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use the <strong>Present Continuous</strong> for actions happening <strong>now</strong>, at the moment of speaking.</p>
            <p>In Khmer we add <em>កំពុង</em>: <em>ខ្ញុំកំពុងអាន</em>. In English we use <strong>am / is / are + verb-ing</strong>: <em>I am reading.</em></p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p></p></th><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>I</p></td><td><p>I am (I'm) eating.</p></td><td><p>I'm not eating.</p></td><td><p>Am I eating?</p></td></tr>
            <tr><td><p>he / she / it</p></td><td><p>She is (she's) eating.</p></td><td><p>She isn't eating.</p></td><td><p>Is she eating?</p></td></tr>
            <tr><td><p>you / we / they</p></td><td><p>They are (they're) eating.</p></td><td><p>They aren't eating.</p></td><td><p>Are they eating?</p></td></tr>
            </tbody></table>
            <p><strong>Spelling of -ing:</strong> read → reading · write → writing (drop e) · swim → swimming · sit → sitting (double the last letter) · lie → lying</p>
            <h2>When to use</h2>
            <ol>
            <li><p>Now — <em>Look! It is raining.</em></p></li>
            <li><p>Around now (this week) — <em>I am studying for my exam this week.</em></p></li>
            <li><p>With: now, right now, at the moment, Look!, Listen!</p></li>
            </ol>
            <p><strong>Note:</strong> Some verbs are not used with -ing: like, love, want, know, need, understand. ❌ <em>I am knowing</em> → ✅ <em>I know</em>.</p>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ I reading a book. → ✅ I am reading a book. — do not forget am / is / are.</p></li>
            <li><p>❌ She is cook now. → ✅ She is cooking now. — add -ing.</p></li>
            <li><p>❌ They are swiming. → ✅ They are swimming. — double the m.</p></li>
            <li><p>❌ I am wanting water. → ✅ I want water.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>យើងប្រើ <strong>Present Continuous</strong> សម្រាប់សកម្មភាពដែលកំពុងកើតឡើងឥឡូវនេះ។</p>
            <p>រូបមន្ត៖ <strong>am / is / are + កិរិយាសព្ទ-ing</strong>។ ពាក្យ «កំពុង» ក្នុងភាសាខ្មែរ = am / is / are + -ing។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ I reading a book. → ✅ I am reading a book. — កុំភ្លេច am / is / are។</p></li>
            <li><p>❌ She is cook now. → ✅ She is cooking now. — បន្ថែម -ing។</p></li>
            <li><p>❌ I am wanting water. → ✅ I want water. — want មិនប្រើ -ing ទេ។</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['I am reading a book now.', 'ខ្ញុំកំពុងអានសៀវភៅឥឡូវនេះ។'],
        ['Look! It is raining.', 'មើល! មេឃកំពុងភ្លៀង។'],
        ['My mother is cooking dinner.', 'ម្តាយខ្ញុំកំពុងធ្វើម្ហូបពេលល្ងាច។'],
        ['The children are playing in the garden.', 'ក្មេងៗកំពុងលេងនៅក្នុងសួនច្បារ។'],
        ["He isn't sleeping. He is watching TV.", 'គាត់មិនកំពុងដេកទេ។ គាត់កំពុងមើលទូរទស្សន៍។'],
        ['Are you listening to me?', 'តើអ្នកកំពុងស្តាប់ខ្ញុំទេ?'],
        ['What are you doing?', 'តើអ្នកកំពុងធ្វើអ្វី?'],
        ['We are studying English this month.', 'យើងកំពុងរៀនភាសាអង់គ្លេសនៅខែនេះ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Present Continuous',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'Be quiet! The baby ___.',
                'options' => ['is sleeping' => true, 'sleeping' => false, 'sleeps' => false],
                'explanation' => 'Happening now: is + verb-ing.',
                'explanation_km' => 'កំពុងកើតឡើងឥឡូវ៖ is + កិរិយាសព្ទ-ing។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'They ___ football right now.',
                'options' => ['are playing' => true, 'is playing' => false, 'are play' => false],
                'explanation' => 'They + are + verb-ing.',
                'explanation_km' => 'They + are + កិរិយាសព្ទ-ing។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => '___ you doing your homework?',
                'options' => ['Are' => true, 'Do' => false, 'Is' => false],
                'explanation' => 'Question: Are you + verb-ing?',
                'explanation_km' => 'សំណួរ៖ Are you + កិរិយាសព្ទ-ing?',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"I am knowing the answer." is a correct sentence.',
                'correct' => false,
                'explanation' => 'Know is not used with -ing: I know the answer.',
                'explanation_km' => 'Know មិនប្រើជាមួយ -ing ទេ៖ I know the answer។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"She is writing an email." is a correct sentence.',
                'correct' => true,
                'explanation' => 'write → writing (drop the e).',
                'explanation_km' => 'write → writing (លុប e)។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Look! The boys ___ (swim) in the river.',
                'answers' => ['are swimming'],
                'explanation' => 'swim → swimming (double the m).',
                'explanation_km' => 'swim → swimming (បន្ថែម m មួយទៀត)។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'I ___ (not / work) today.',
                'answers' => ['am not working'],
                'explanation' => 'Negative: am not + verb-ing.',
                'explanation_km' => 'អវិជ្ជមាន៖ am not + កិរិយាសព្ទ-ing។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'My father reading the newspaper.',
                'options' => ['My father' => false, 'reading' => true, 'the' => false, 'newspaper.' => false],
                'explanation' => 'We need is: My father is reading.',
                'explanation_km' => 'ត្រូវការ is៖ My father is reading។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['What are you doing now?'],
                'explanation' => 'Question word + are + you + verb-ing + now?',
                'explanation_km' => 'ពាក្យសំណួរ + are + you + កិរិយាសព្ទ-ing + now?',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Listen! Someone ___ at the door.',
                'options' => ['is knocking' => true, 'knocks' => false, 'knocking' => false],
                'explanation' => 'Happening now (Listen!): is + verb-ing.',
                'explanation_km' => 'កំពុងកើតឡើង (Listen!)៖ is + កិរិយាសព្ទ-ing។',
            ],
        ],
    ],
];
