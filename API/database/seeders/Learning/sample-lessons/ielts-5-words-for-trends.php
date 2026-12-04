<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'ielts-preparation',

    'lesson' => [
        'skill' => 'vocabulary',
        'slug' => 'ielts-words-for-describing-trends',
        'title_en' => 'Words for describing trends',
        'title_km' => 'ពាក្យសម្រាប់ពិពណ៌នានិន្នាការ',
        'summary' => 'Learn the words you need for Writing Task 1: rise, fall, fluctuate, peak, sharply, gradually and more.',
        'sort_order' => 5,

        'content' => <<<'HTML'
            <p>Learn the words with the <strong>flashcards</strong>: tap a card to see the meaning. Then play the <strong>matching game</strong>.</p>
            <h2>Good to know</h2>
            <ul>
            <li><p>In Writing Task 1, you describe how numbers <strong>change</strong> (a trend). Do not repeat <em>increase</em> ten times — the examiner looks for a <strong>range</strong> of words.</p></li>
            <li><p>There are two patterns. Learn both:<br><strong>verb + adverb:</strong> <em>Sales rose sharply.</em><br><strong>adjective + noun:</strong> <em>There was a sharp rise in sales.</em></p></li>
            <li><p>Past forms: rise → <strong>rose</strong> → risen · fall → <strong>fell</strong> → fallen. Most graphs are about the past, so you will use these a lot.</p></li>
            <li><p>Say <strong>how much</strong>: <em>slightly</em> (a little), <em>gradually / steadily</em> (slowly), <em>sharply / dramatically</em> (a lot, quickly).</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ចំណាំ</h2>
            <ul>
            <li><p>ក្នុង Writing Task 1 អ្នកពិពណ៌នាពីការប្រែប្រួលនៃលេខ (និន្នាការ)។ កុំប្រើពាក្យ <em>increase</em> ដដែលៗ — អ្នកវាយតម្លៃចង់ឃើញពាក្យចម្រុះ។</p></li>
            <li><p>មានពីរទម្រង់៖ <strong>កិរិយាសព្ទ + គុណកិរិយា</strong> (<em>Sales rose sharply.</em>) និង <strong>គុណនាម + នាម</strong> (<em>There was a sharp rise in sales.</em>)។</p></li>
            <li><p>ទម្រង់អតីតកាល៖ rise → rose · fall → fell។</p></li>
            </ul>
            HTML,
    ],

    // Flashcards + matching game: [word, simple English meaning, Khmer, example]
    'words' => [
        ['rise / increase', 'to go up', 'កើនឡើង', 'The number of students rose from 200 to 350.'],
        ['fall / decrease', 'to go down', 'ថយចុះ / ធ្លាក់ចុះ', 'Bicycle use fell by 12% between 2000 and 2020.'],
        ['fluctuate', 'to go up and down many times', 'ប្រែប្រួលឡើងចុះ', 'The price of rice fluctuated during the year.'],
        ['peak', 'to reach the highest point', 'ឡើងដល់កម្រិតខ្ពស់បំផុត', 'Visitor numbers peaked in December.'],
        ['remain stable', 'to stay the same', 'នៅថេរ / មិនប្រែប្រួល', 'The figure remained stable at 40%.'],
        ['double', 'to become two times bigger', 'កើនទ្វេដង', 'Internet use doubled in five years.'],
        ['sharply / dramatically', 'by a large amount, quickly', 'យ៉ាងខ្លាំង / យ៉ាងគំហុក', 'Car sales increased sharply after 2015.'],
        ['slightly', 'by a small amount', 'បន្តិច', 'The temperature fell slightly in July.'],
        ['gradually / steadily', 'slowly, over a long time', 'បន្តិចម្តងៗ / ជាលំដាប់', 'The population grew steadily.'],
        ['proportion', 'a part of the whole, often given as a %', 'សមាមាត្រ / ភាគរយ', 'The proportion of people who walk to work is small.'],
        ['the majority', 'more than half', 'ភាគច្រើន', 'The majority of students use a motorbike.'],
        ['overall', 'in general; looking at the whole picture', 'ជារួម', 'Overall, car use increased while bicycle use fell.'],
    ],

    'examples' => [
        ['Sales rose sharply. / There was a sharp rise in sales.', 'ការលក់កើនឡើងយ៉ាងខ្លាំង។'],
        ['The figure remained stable at around 40%.', 'តួលេខនៅថេរប្រហែល 40%។'],
        ['Overall, car use increased, whereas bicycle use fell.', 'ជារួម ការប្រើរថយន្តកើនឡើង ចំណែកឯការប្រើកង់ថយចុះ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: Words for describing trends',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'The number of tourists went up and down many times during the year. It ___.',
                'options' => ['fluctuated' => true, 'peaked' => false, 'remained stable' => false],
                'explanation' => 'Up and down many times = fluctuate.',
                'explanation_km' => 'ឡើងចុះច្រើនដង = fluctuate។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Prices went from $10 to $10.20. They rose ___.',
                'options' => ['slightly' => true, 'dramatically' => false, 'sharply' => false],
                'explanation' => 'A very small change = slightly.',
                'explanation_km' => 'ការប្រែប្រួលតិចតួចបំផុត = slightly។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Sales were 500 in 2020 and 1,000 in 2024. Sales ___.',
                'options' => ['doubled' => true, 'halved' => false, 'remained stable' => false],
                'explanation' => '1,000 is two times 500 = doubled.',
                'explanation_km' => '1,000 គឺពីរដងនៃ 500 = doubled (កើនទ្វេដង)។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Last year, the number of students ___ (fall) from 300 to 250.',
                'answers' => ['fell'],
                'explanation' => 'Past Simple of fall is fell.',
                'explanation_km' => 'អតីតកាលនៃ fall គឺ fell។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'There was a ___ rise in prices. (adjective of "sharply")',
                'answers' => ['sharp'],
                'explanation' => 'Before a noun (rise), use the adjective: a sharp rise.',
                'explanation_km' => 'នៅមុខនាម (rise) ប្រើគុណនាម៖ a sharp rise។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"The majority" means less than half.',
                'correct' => false,
                'explanation' => 'The majority = more than half.',
                'explanation_km' => 'The majority = ច្រើនជាងពាក់កណ្តាល។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'The number of cars increased dramatical between 2010 and 2020.',
                'options' => ['The number of cars' => false, 'increased' => false, 'dramatical' => true, 'between 2010 and 2020.' => false],
                'explanation' => 'After a verb, use an adverb: increased dramatically.',
                'explanation_km' => 'បន្ទាប់ពីកិរិយាសព្ទ ប្រើគុណកិរិយា៖ increased dramatically។',
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['Visitor numbers peaked in December.'],
                'explanation' => 'Subject (Visitor numbers) + verb (peaked) + time (in December).',
                'explanation_km' => 'ប្រធាន (Visitor numbers) + កិរិយាសព្ទ (peaked) + ពេលវេលា (in December)។',
            ],
        ],
    ],
];
