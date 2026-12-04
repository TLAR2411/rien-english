<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-real-life',

    'lesson' => [
        'slug' => 'second-conditional',
        'title_en' => 'Second conditional: If I had …, I would …',
        'title_km' => 'ប្រយោគលក្ខខណ្ឌទី២៖ If I had …, I would …',
        'summary' => 'Talk about imagined or unlikely situations: If I had a lot of money, I would travel the world.',
        'sort_order' => 4,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use the <strong>second conditional</strong> for situations that are not real now, or are not likely to happen. We imagine them.</p>
            <p><em>If I had a car, I would drive to work.</em> (But I don't have a car.)</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p>If part</p></th><th><p>Result part</p></th></tr>
            <tr><td><p>If + Past Simple</p></td><td><p>would / wouldn't + base verb</p></td></tr>
            <tr><td><p>If I won the lottery,</p></td><td><p>I would buy a house.</p></td></tr>
            <tr><td><p>If she lived near here,</p></td><td><p>she'd visit us more often.</p></td></tr>
            </tbody></table>
            <p><strong>If I were you, …</strong> — we use <em>were</em> for all persons, and it is common for advice: <em>If I were you, I would study medicine.</em></p>
            <h2>First or second?</h2>
            <p>First: possible and real → <em>If it rains tomorrow, I will stay home.</em></p>
            <p>Second: imagined / unlikely → <em>If I were a bird, I would fly to Paris.</em></p>
            <h2>When to use</h2>
            <ol>
            <li><p>Imagined situations now — <em>If I lived in Paris, I would speak French.</em></p></li>
            <li><p>Unlikely future situations — <em>If I won the lottery, I would build a school.</em></p></li>
            <li><p>Advice — <em>If I were you, I would take the job.</em></p></li>
            <li><p>Dreams and wishes — <em>If I had wings, I would fly.</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ If I would have money, I would buy it. → ✅ If I had money, I would buy it. — no would in the if part.</p></li>
            <li><p>❌ If I have a million dollars, I would … → ✅ If I had a million dollars, I would …</p></li>
            <li><p>❌ I would bought a car. → ✅ I would buy a car. — base verb after would.</p></li>
            <li><p>❌ If I was you … (informal) → ✅ If I were you … (better for exams)</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p>ប្រយោគលក្ខខណ្ឌទី២ សម្រាប់ស្ថានភាពស្រមើស្រមៃ ឬមិនទំនងនឹងកើតឡើង។</p>
            <p>រូបមន្ត៖ <strong>If + Past Simple, would + កិរិយាសព្ទដើម</strong>។</p>
            <p><em>If I were you, I would …</em> = បើខ្ញុំជាអ្នក ខ្ញុំនឹង… (សម្រាប់ផ្តល់ដំបូន្មាន)។</p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ If I would have money → ✅ If I had money</p></li>
            <li><p>❌ I would bought → ✅ I would buy</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['If I had a lot of money, I would travel the world.', 'បើខ្ញុំមានលុយច្រើន ខ្ញុំនឹងធ្វើដំណើរជុំវិញពិភពលោក។'],
        ['If I were you, I would talk to the teacher.', 'បើខ្ញុំជាអ្នក ខ្ញុំនឹងនិយាយជាមួយគ្រូ។'],
        ['If she spoke English, she could get a better job.', 'បើនាងចេះនិយាយភាសាអង់គ្លេស នាងអាចរកការងារល្អជាងនេះ។'],
        ['If we lived by the sea, we would swim every day.', 'បើយើងរស់នៅក្បែរសមុទ្រ យើងនឹងហែលទឹករៀងរាល់ថ្ងៃ។'],
        ['What would you do if you lost your phone?', 'តើអ្នកនឹងធ្វើអ្វី បើអ្នកបាត់ទូរស័ព្ទ?'],
        ["I wouldn't do that if I were you.", 'ខ្ញុំនឹងមិនធ្វើបែបនោះទេ បើខ្ញុំជាអ្នក។'],
        ['If he had more time, he would learn to play the guitar.', 'បើគាត់មានពេលច្រើនជាងនេះ គាត់នឹងរៀនលេងហ្គីតា។'],
        ['If it were cheaper, I would buy it.', 'បើវាថោកជាងនេះ ខ្ញុំនឹងទិញវា។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Second conditional',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'If I ___ a car, I would drive you home.',
                'options' => ['had' => true, 'have' => false, 'would have' => false],
                'explanation' => 'If part: Past Simple.',
                'explanation_km' => 'ផ្នែក if៖ Past Simple។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'If she studied harder, she ___ the exam.',
                'options' => ['would pass' => true, 'will pass' => false, 'would passed' => false],
                'explanation' => 'Result part: would + base verb.',
                'explanation_km' => 'ផ្នែកលទ្ធផល៖ would + កិរិយាសព្ទដើម។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'If I ___ you, I would say sorry.',
                'options' => ['were' => true, 'am' => false, 'be' => false],
                'explanation' => 'For advice: If I were you.',
                'explanation_km' => 'សម្រាប់ដំបូន្មាន៖ If I were you។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"If I would know the answer, I would tell you." is a correct sentence.',
                'correct' => false,
                'explanation' => 'No would in the if part: If I knew the answer, …',
                'explanation_km' => 'គ្មាន would ក្នុងផ្នែក if៖ If I knew the answer, …',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"What would you do if you won a million dollars?" is a correct sentence.',
                'correct' => true,
                'explanation' => 'Would + base verb, and if + Past Simple.',
                'explanation_km' => 'Would + កិរិយាសព្ទដើម និង if + Past Simple។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'If we ___ (live) in the city, we would not need a car.',
                'answers' => ['lived'],
                'explanation' => 'If part: Past Simple.',
                'explanation_km' => 'ផ្នែក if៖ Past Simple។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['If I were rich, I would help poor people.'],
                'explanation' => 'If + were + adjective, + would + verb.',
                'explanation_km' => 'If + were + គុណនាម, + would + កិរិយាសព្ទ។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'If he had a job, he would bought a house.',
                'options' => ['If he had' => false, 'a job,' => false, 'he would bought' => true, 'a house.' => false],
                'explanation' => 'After would, use the base verb: would buy.',
                'explanation_km' => 'បន្ទាប់ពី would ប្រើកិរិយាសព្ទដើម៖ would buy។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'I ___ that phone if I didn\'t need it.',
                'options' => ['wouldn\'t buy' => true, 'won\'t buy' => false, 'didn\'t buy' => false],
                'explanation' => 'Result part: wouldn\'t + base verb.',
                'explanation_km' => 'ផ្នែកលទ្ធផល៖ wouldn\'t + កិរិយាសព្ទដើម។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'If I ___ (know) his number, I would call him.',
                'answers' => ['knew'],
                'explanation' => 'If + Past Simple: know → knew.',
                'explanation_km' => 'If + Past Simple៖ know → knew។',
            ],
        ],
    ],
];
