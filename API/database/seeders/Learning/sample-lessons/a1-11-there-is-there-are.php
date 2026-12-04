<?php

// Content must be reviewed by an English teacher before launch.
// (Khmer text: please also check with a Khmer teacher.)

return [
    'course' => 'english-for-beginners',

    'lesson' => [
        'slug' => 'there-is-there-are',
        'title_en' => 'There is, there are',
        'title_km' => 'There is, there are (មាន)',
        'summary' => 'Say that something exists in a place: There is a bank near my house.',
        'sort_order' => 11,

        'content' => <<<'HTML'
            <h2>Explanation</h2>
            <p>We use <strong>there is</strong> and <strong>there are</strong> to say that something exists, often in a place.</p>
            <p>In Khmer we say <em>មានធនាគារមួយនៅជិតផ្ទះខ្ញុំ</em>. Many students say <em>"Have a bank near my house"</em> — this is wrong. In English we say <strong>There is</strong> a bank near my house.</p>
            <h2>Form</h2>
            <table><tbody>
            <tr><th><p></p></th><th><p>Positive</p></th><th><p>Negative</p></th><th><p>Question</p></th></tr>
            <tr><td><p>One thing</p></td><td><p>There is (there's) a cat.</p></td><td><p>There isn't a cat.</p></td><td><p>Is there a cat?</p></td></tr>
            <tr><td><p>Many things</p></td><td><p>There are two cats.</p></td><td><p>There aren't any cats.</p></td><td><p>Are there any cats?</p></td></tr>
            </tbody></table>
            <p><strong>Short answers:</strong> Yes, there is. / No, there isn't. · Yes, there are. / No, there aren't.</p>
            <p><strong>How many …?</strong> How many students are there in your class?</p>
            <h2>When to use</h2>
            <ol>
            <li><p>To describe a place — <em>There is a big market in my town.</em></p></li>
            <li><p>To say how many — <em>There are five people in my family.</em></p></li>
            <li><p>To ask if something is there — <em>Is there a toilet here?</em></p></li>
            </ol>
            <h2>Common mistakes</h2>
            <ul>
            <li><p>❌ Have a school near my house. → ✅ There is a school near my house.</p></li>
            <li><p>❌ There is many cars. → ✅ There are many cars. — many things: are.</p></li>
            <li><p>❌ Is there have a bank? → ✅ Is there a bank?</p></li>
            <li><p>❌ There are a book on the desk. → ✅ There is a book on the desk.</p></li>
            </ul>
            HTML,

        'content_km' => <<<'HTML'
            <h2>ការពន្យល់</h2>
            <p><strong>There is</strong> (មួយ) និង <strong>there are</strong> (ច្រើន) មានន័យថា «មាន» នៅកន្លែងណាមួយ។</p>
            <p>កុំបកប្រែពាក្យ «មាន» ជា <em>have</em>។ ❌ <em>Have a bank near here.</em> ✅ <em>There is a bank near here.</em></p>
            <h2>កំហុសដែលអ្នកនិយាយខ្មែរតែងធ្វើ</h2>
            <ul>
            <li><p>❌ Have a school near my house. → ✅ There is a school near my house.</p></li>
            <li><p>❌ There is many cars. → ✅ There are many cars. — របស់ច្រើន ប្រើ are។</p></li>
            </ul>
            HTML,
    ],

    'examples' => [
        ['There is a market near my house.', 'មានផ្សារមួយនៅជិតផ្ទះខ្ញុំ។'],
        ['There are five people in my family.', 'គ្រួសារខ្ញុំមានមនុស្សប្រាំនាក់។'],
        ["There isn't a hospital in my village.", 'នៅភូមិខ្ញុំគ្មានមន្ទីរពេទ្យទេ។'],
        ['Are there any good restaurants here?', 'តើនៅទីនេះមានភោជនីយដ្ឋានល្អៗទេ?'],
        ['Is there a toilet on this floor?', 'តើនៅជាន់នេះមានបន្ទប់ទឹកទេ?'],
        ['There are many temples in Siem Reap.', 'នៅសៀមរាបមានប្រាសាទជាច្រើន។'],
        ['How many students are there in your class?', 'តើថ្នាក់របស់អ្នកមានសិស្សប៉ុន្មាននាក់?'],
        ["There aren't any eggs in the fridge.", 'គ្មានស៊ុតនៅក្នុងទូទឹកកកទេ។'],
    ],

    'quiz' => [
        'title' => 'Quiz: There is, there are',
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => '___ a big tree in our garden.',
                'options' => ['There is' => true, 'There are' => false, 'Have' => false],
                'explanation' => 'One thing: there is.',
                'explanation_km' => 'របស់មួយ៖ there is។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'There ___ three banks on this street.',
                'options' => ['are' => true, 'is' => false, 'has' => false],
                'explanation' => 'Many things: there are.',
                'explanation_km' => 'របស់ច្រើន៖ there are។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => '___ there a pharmacy near here?',
                'options' => ['Is' => true, 'Are' => false, 'Does' => false],
                'explanation' => 'Question with one thing: Is there …?',
                'explanation_km' => 'សំណួរជាមួយរបស់មួយ៖ Is there …?',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"Have many students in my school." is a correct sentence.',
                'correct' => false,
                'explanation' => 'Use there are: There are many students in my school.',
                'explanation_km' => 'ប្រើ there are៖ There are many students in my school។',
            ],
            [
                'type' => 'true_false',
                'prompt' => '"There aren\'t any chairs in the room." is a correct sentence.',
                'correct' => true,
                'explanation' => 'Negative with many things: there aren\'t any.',
                'explanation_km' => 'អវិជ្ជមានជាមួយរបស់ច្រើន៖ there aren\'t any។',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Is there a bus station here? — No, there ___.',
                'answers' => ["isn't", 'is not'],
                'explanation' => "Short answer: No, there isn't.",
                'explanation_km' => "ចម្លើយខ្លី៖ No, there isn't។",
            ],
            [
                'type' => 'word_order',
                'prompt' => 'Put the words in order.',
                'answers' => ['There are two cats under the table.'],
                'explanation' => 'There are + how many + what + where.',
                'explanation_km' => 'There are + ចំនួន + អ្វី + ទីកន្លែង។',
            ],
            [
                'type' => 'find_error',
                'prompt' => 'There is four rooms in my house.',
                'options' => ['There is' => true, 'four rooms' => false, 'in' => false, 'my house.' => false],
                'explanation' => 'Four rooms = many: There are four rooms.',
                'explanation_km' => 'បន្ទប់បួន = ច្រើន៖ There are four rooms។',
            ],
            [
                'type' => 'multiple_choice',
                'prompt' => 'How many people ___ in your family?',
                'options' => ['are there' => true, 'there are' => false, 'is there' => false],
                'explanation' => 'Question: How many + noun + are there?',
                'explanation_km' => 'សំណួរ៖ How many + នាម + are there?',
            ],
            [
                'type' => 'fill_blank',
                'prompt' => 'Are there any eggs? — Yes, there ___.',
                'answers' => ['are'],
                'explanation' => 'Short answer: Yes, there are.',
                'explanation_km' => 'ចម្លើយខ្លី៖ Yes, there are។',
            ],
        ],
    ],
];
