<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'ielts-preparation',

    'lesson' => [
        'skill' => 'reading',
        'slug' => 'ielts-reading-true-false-not-given',
        'title_en' => 'IELTS Reading: True, False or Not Given',
        'title_km' => 'IELTS Reading៖ True, False ឬ Not Given',
        'summary' => 'Learn how to answer True / False / Not Given questions, then practise with a text about the Tonle Sap lake.',
        'sort_order' => 2,

        'content' => <<<'HTML'
            <h2>Before you read</h2>
            <p>True / False / Not Given is one of the most common question types in IELTS Reading — and one of the hardest. You read a statement and decide if it agrees with the text.</p>
            <table><tbody>
            <tr><th><p>Answer</p></th><th><p>It means</p></th></tr>
            <tr><td><p><strong>True</strong></p></td><td><p>The text says the same thing (often with different words).</p></td></tr>
            <tr><td><p><strong>False</strong></p></td><td><p>The text says the <strong>opposite</strong>.</p></td></tr>
            <tr><td><p><strong>Not Given</strong></p></td><td><p>The text does not say. You cannot know if it is true or false.</p></td></tr>
            </tbody></table>
            <h3>How to answer</h3>
            <ol>
            <li><p>Read the statement and underline the <strong>key words</strong> (names, numbers, places).</p></li>
            <li><p><strong>Scan</strong> the text for those key words. The answers come in the same order as the text.</p></li>
            <li><p>Read that part carefully. Look for words with the same meaning (<em>large → big</em>, <em>start → begin</em>).</p></li>
            <li><p>Use <strong>only the text</strong>, not what you already know. If the text does not say it, the answer is Not Given.</p></li>
            </ol>
            <p>Watch for small words that change the meaning: <em>always, never, only, all, most, some</em>.</p>
            <h2>Read the text</h2>
            <h3>The lake that changes direction</h3>
            <p><strong>A</strong> The Tonle Sap is the largest freshwater lake in Southeast Asia. It lies in the centre of Cambodia and is joined to the Mekong River by the Tonle Sap River, which meets the Mekong at Phnom Penh.</p>
            <p><strong>B</strong> For most of the year, water flows out of the lake, down the river and into the Mekong. However, during the rainy season, which usually begins in May or June, the Mekong rises so high that it pushes water back up the Tonle Sap River. The river changes direction and the lake starts to fill. At its largest, the lake covers an area several times bigger than in the dry season, and its depth grows from around one metre to as much as nine metres.</p>
            <p><strong>C</strong> When the water rises, it floods the forests around the lake. These flooded forests are perfect places for fish to breed and find food. As a result, the Tonle Sap has one of the most productive inland fisheries in the world, and fish from the lake are an important source of protein for millions of Cambodians.</p>
            <p><strong>D</strong> More than a million people live around the lake. Many of them live in floating villages, where houses, schools and even shops sit on boats or on tall wooden posts called stilts. Their lives follow the rise and fall of the water.</p>
            <p><strong>E</strong> Each year, usually in November, the river returns to its normal direction. Cambodians celebrate this moment with Bon Om Touk, the Water Festival, when hundreds of long boats race on the river in Phnom Penh.</p>
            <p><strong>F</strong> Today, the lake faces serious problems. Dams built upstream on the Mekong, overfishing and changes in the climate may all reduce the amount of water and fish. In 1997, UNESCO named the Tonle Sap a biosphere reserve to help protect it.</p>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការណែនាំ</h2>
            <ul>
            <li><p><strong>True</strong> — អត្ថបទនិយាយដូចគ្នា (ជាញឹកញាប់ប្រើពាក្យផ្សេង)។</p></li>
            <li><p><strong>False</strong> — អត្ថបទនិយាយផ្ទុយពីនេះ។</p></li>
            <li><p><strong>Not Given</strong> — អត្ថបទមិនបាននិយាយទេ។ អ្នកមិនអាចដឹងថាពិត ឬមិនពិតទេ។</p></li>
            </ul>
            <p>ប្រើតែព័ត៌មានក្នុងអត្ថបទប៉ុណ្ណោះ មិនមែនអ្វីដែលអ្នកដឹងរួចហើយទេ។ ប្រយ័ត្នពាក្យតូចៗដូចជា <em>always, never, only, all, most</em> ព្រោះវាប្តូរអត្ថន័យ។</p>
            <p>ចម្លើយតែងតែមកតាមលំដាប់នៃអត្ថបទ។</p>
            HTML,
    ],

    // "Words to know" — shown under the text
    'words' => [
        ['freshwater', 'water that is not salty, like in rivers and lakes', 'ទឹកសាប', 'The Tonle Sap is a freshwater lake.'],
        ['flow', 'to move along in one direction, like water', 'ហូរ', 'Water flows out of the lake into the Mekong.'],
        ['flood', 'to cover land with water', 'ជន់លិច', 'The rising water floods the forests.'],
        ['breed', 'to have babies (for animals and fish)', 'បង្កាត់ពូជ / ពងកូន', 'The forests are perfect places for fish to breed.'],
        ['productive', 'making or giving a lot', 'ផ្តល់ផលច្រើន', 'It is one of the most productive fisheries in the world.'],
        ['source', 'the place something comes from', 'ប្រភព', 'Fish are an important source of protein.'],
        ['stilts', 'tall posts that hold a house above the ground or water', 'សសរផ្ទះខ្ពស់', 'Some houses stand on stilts.'],
        ['upstream', 'higher up a river, nearer to where it starts', 'ផ្នែកខាងលើទន្លេ', 'Dams were built upstream on the Mekong.'],
        ['overfishing', 'catching too many fish', 'ការនេសាទហួសកម្រិត', 'Overfishing may reduce the number of fish.'],
    ],

    'examples' => [
        ['The river changes direction and the lake starts to fill.', 'ទន្លេប្តូរទិសដៅ ហើយបឹងចាប់ផ្តើមពេញទឹក។'],
        ['If the text does not say it, the answer is Not Given.', 'បើអត្ថបទមិននិយាយ ចម្លើយគឺ Not Given។'],
        ['The answers come in the same order as the text.', 'ចម្លើយមកតាមលំដាប់ដូចអត្ថបទ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: The lake that changes direction',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'The Tonle Sap River joins the Mekong at Phnom Penh.',
                'options' => ['True' => true, 'False' => false, 'Not Given' => false],
                'explanation' => 'Paragraph A: "…the Tonle Sap River, which meets the Mekong at Phnom Penh." Meets = joins.',
                'explanation_km' => 'កថាខណ្ឌ A៖ «…which meets the Mekong at Phnom Penh.» meets មានន័យដូច joins។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The Tonle Sap River always flows towards the Mekong.',
                'options' => ['True' => false, 'False' => true, 'Not Given' => false],
                'explanation' => 'Paragraph B: in the rainy season the river changes direction. "Always" is the opposite of the text.',
                'explanation_km' => 'កថាខណ្ឌ B៖ នៅរដូវវស្សា ទន្លេប្តូរទិសដៅ។ ពាក្យ «always» ផ្ទុយពីអត្ថបទ។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'The lake is deepest during the dry season.',
                'options' => ['True' => false, 'False' => true, 'Not Given' => false],
                'explanation' => 'Paragraph B: the lake becomes much deeper in the rainy season, so the text says the opposite.',
                'explanation_km' => 'កថាខណ្ឌ B៖ បឹងជ្រៅជាងនៅរដូវវស្សា ដូច្នេះអត្ថបទនិយាយផ្ទុយ។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Most of the fish caught in the lake are sold to other countries.',
                'options' => ['True' => false, 'False' => false, 'Not Given' => true],
                'explanation' => 'The text says fish are important for Cambodians, but it says nothing about selling fish to other countries.',
                'explanation_km' => 'អត្ថបទនិយាយថាត្រីសំខាន់សម្រាប់ប្រជាជនកម្ពុជា ប៉ុន្តែមិននិយាយពីការលក់ត្រីទៅប្រទេសផ្សេងទេ។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Over one million people live around the Tonle Sap.',
                'options' => ['True' => true, 'False' => false, 'Not Given' => false],
                'explanation' => 'Paragraph D: "More than a million people live around the lake." More than = over.',
                'explanation_km' => 'កថាខណ្ឌ D៖ «More than a million people…» more than មានន័យដូច over។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Houses in floating villages are cheaper than houses in Phnom Penh.',
                'options' => ['True' => false, 'False' => false, 'Not Given' => true],
                'explanation' => 'Paragraph D describes floating villages but says nothing about prices.',
                'explanation_km' => 'កថាខណ្ឌ D ពិពណ៌នាភូមិបណ្តែតទឹក ប៉ុន្តែមិននិយាយពីតម្លៃផ្ទះទេ។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Long boats race in Phnom Penh during the Water Festival.',
                'options' => ['True' => true, 'False' => false, 'Not Given' => false],
                'explanation' => 'Paragraph E: "…hundreds of long boats race on the river in Phnom Penh."',
                'explanation_km' => 'កថាខណ្ឌ E៖ «…hundreds of long boats race on the river in Phnom Penh.»',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Scientists believe the lake will disappear within fifty years.',
                'options' => ['True' => false, 'False' => false, 'Not Given' => true],
                'explanation' => 'Paragraph F talks about problems, but not about scientists or the lake disappearing.',
                'explanation_km' => 'កថាខណ្ឌ F និយាយពីបញ្ហា ប៉ុន្តែមិននិយាយពីអ្នកវិទ្យាសាស្ត្រ ឬបឹងបាត់ទៅវិញទេ។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'Which paragraph explains why the lake has so many fish?',
                'options' => ['Paragraph A' => false, 'Paragraph C' => true, 'Paragraph D' => false, 'Paragraph F' => false],
                'explanation' => 'Paragraph C: the flooded forests are perfect places for fish to breed and find food.',
                'explanation_km' => 'កថាខណ្ឌ C៖ ព្រៃលិចទឹក ជាកន្លែងល្អសម្រាប់ត្រីពងកូន និងរកចំណី។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'In 1997, UNESCO named the lake a biosphere ___.',
                'answers' => ['reserve'],
                'explanation' => 'Paragraph F: "UNESCO named the Tonle Sap a biosphere reserve."',
                'explanation_km' => 'កថាខណ្ឌ F៖ «UNESCO named the Tonle Sap a biosphere reserve.»',
            ],
        ],
    ],
];
